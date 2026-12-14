<?php

declare(strict_types=1);

namespace B13\Proxycachemanager\Cache\Backend;

/*
 * This file is part of the b13 TYPO3 extensions family.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

use B13\Proxycachemanager\Provider\ProxyProviderInterface;
use B13\Proxycachemanager\ProxyConfiguration;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Serializer\AuthenticatedMessageDeserializer;
use TYPO3\CMS\Core\Serializer\DeserializationService;
use TYPO3\CMS\Core\Serializer\Exception\DeserializerException;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * behaves like the Typo3DatabaseBackend and stores frontend URLs of pages in a database
 * when removing or flushing, additionally does a HTTP Request
 * of course "setting" works naturally in am already working reverse proxy environment.
 */
class ReverseProxyCacheBackend extends Typo3DatabaseBackend
{
    use LoggerAwareTrait;
    protected ?ProxyProviderInterface $reverseProxyProvider = null;
    protected ?FrontendInterface $frontend = null;
    protected ?AuthenticatedMessageDeserializer $deserializer = null;

    /**
     * Keep a reference to the frontend: entries are serialized (and HMAC-signed)
     * by the VariableFrontend, so only the frontend can turn them back into URLs.
     */
    public function setCache(FrontendInterface $cache): void
    {
        parent::setCache($cache);
        $this->frontend = $cache;
    }

    public function setReverseProxyProvider(ProxyProviderInterface $reverseProxyProvider)
    {
        $this->reverseProxyProvider = $reverseProxyProvider;
    }

    /**
     * The provider is resolved lazily instead of being passed as cache option, so no
     * object instance needs to be stored in $GLOBALS['TYPO3_CONF_VARS'].
     * */
    protected function getReverseProxyProvider(): ProxyProviderInterface
    {
        return $this->reverseProxyProvider ??= GeneralUtility::makeInstance(ProxyConfiguration::class)->getProxyProvider();
    }

    /**
     * Removes all cache entries of this cache.
     * Also let the proxy provider know to clear everything as well.
     */
    public function flush(): void
    {
        // make the HTTP Purge call
        if ($this->getReverseProxyProvider()->isActive()) {
            $urls = $this->getAllCachedUrls();
            $this->getReverseProxyProvider()->flushAllUrls($urls);
        }
        parent::flush();
    }

    /**
     * Removes all cache entries of this cache which are tagged by the specified tag.
     *
     * @param string $tag The tag the entries must have
     */
    public function flushByTag($tag): void
    {
        if ($this->getReverseProxyProvider()->isActive()) {
            $identifiers = $this->findIdentifiersByTag($tag);
            foreach ($identifiers as $entryIdentifier) {
                $url = $this->resolveCachedUrl($entryIdentifier);
                if ($url !== null) {
                    $this->getReverseProxyProvider()->flushCacheForUrls([$url]);
                }
            }
        }

        parent::flushByTag($tag);
    }

    /**
     * Removes all entries tagged by any of the specified tags.
     *
     * @param string[] $tags
     */
    public function flushByTags(array $tags): void
    {
        if ($this->getReverseProxyProvider()->isActive()) {
            $identifiers = [];
            foreach ($tags as $tag) {
                $identifiers = array_merge($identifiers, $this->findIdentifiersByTag($tag));
            }
            $identifiers = array_unique($identifiers);

            $urls = [];
            foreach ($identifiers as $entryIdentifier) {
                $url = $this->resolveCachedUrl($entryIdentifier);
                if ($url !== null) {
                    $urls[] = $url;
                }
            }
            $urls = array_unique($urls);

            if ($urls !== []) {
                $this->getReverseProxyProvider()->flushCacheForUrls($urls);
            }
        }

        try {
            parent::flushByTags($tags);
        } catch (\Throwable $e) {
            $this->logger->error('Failed to flush ' . count($tags) . ' tags. SQL query limit exceeded. See the list of all tags ' . implode(', ', $tags));
        }
    }

    /**
     * Fetch all URLs in the cache.
     *
     * The URLs are decoded from the rows of a single query. Resolving them through the
     * frontend would run one more query per row, which makes flushing a cache with many
     * entries (e.g. "Flush frontend caches" in the backend) take minutes.
     */
    protected function getAllCachedUrls(): array
    {
        $urls = [];
        $conn = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable($this->cacheTable);
        $result = $conn->select(['identifier', 'content'], $this->cacheTable);
        while ($row = $result->fetchAssociative()) {
            $url = $this->decodeCachedUrl((string)$row['content']);
            if ($url !== null) {
                $urls[$url] = true;
            }
        }
        return array_keys($urls);
    }

    /**
     * Decodes the URL from the raw content of a cache row, the same way the
     * VariableFrontend does on get(), without loading the row again.
     */
    protected function decodeCachedUrl(string $rawContent): ?string
    {
        if ($rawContent !== '' && $this->compression) {
            $rawContent = @gzuncompress($rawContent);
            if ($rawContent === false) {
                return null;
            }
        }

        // Legacy: rows from < 5.0.0 stored the plain URL directly.
        if (preg_match('#^https?://#', $rawContent)) {
            return $rawContent;
        }

        if (!$this->frontend instanceof VariableFrontend) {
            return null;
        }
        try {
            $this->deserializer ??= new AuthenticatedMessageDeserializer(new HashService(), new DeserializationService());
            $url = $this->deserializer->deserialize($rawContent, VariableFrontend::class);
        } catch (DeserializerException) {
            return null;
        }
        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * Resolves the plain page URL stored for a cache entry.
     *
     * Since the backend no longer implements TransientBackendInterface (the v14
     * contract is incompatible with Typo3DatabaseBackend), the configured
     * VariableFrontend serializes — and on v13.4+ HMAC-signs — every entry before
     * it is written to the database. Reads must therefore go through the frontend
     * to obtain the original URL again; the backend's own get() only yields the
     * serialized blob, which contains no parseable host and is dropped by providers.
     *
     * Rows written by older versions (TransientBackendInterface era) still hold the
     * plain URL and fail deserialization, so we fall back to the raw value for those.
     */
    protected function resolveCachedUrl(string $entryIdentifier, ?string $rawContent = null): ?string
    {
        $url = $this->frontend?->get($entryIdentifier);
        if (is_string($url) && $url !== '') {
            return $url;
        }

        // Legacy fallback: rows from < 5.0.0 stored the plain URL directly.
        if ($rawContent === null) {
            $rawContent = (string)$this->get($entryIdentifier);
        }
        if (preg_match('#^https?://#', $rawContent)) {
            return $rawContent;
        }

        return null;
    }
}
