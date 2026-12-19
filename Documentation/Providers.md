# Providers

A provider purges URLs at your CDN or reverse proxy. b13 maintains these
adapters:

| CDN | Package | Provider class |
|---|---|---|
| Cloudflare | [b13/cloudflare-cdn](https://github.com/b13/cloudflare-cdn) | `B13\CloudflareCDN\Provider\CloudflareProxyProvider` |
| Akamai | [b13/akamai](https://github.com/b13/akamai) | `B13\Akamai\Provider\AkamaiProxyProvider` |

Each adapter also ships a CLI command to purge URLs or a whole zone by hand.
How to set up credentials is described in its README.

## Cloudflare

```bash
composer req b13/cloudflare-cdn
```

Set the environment variable `CLOUDFLARE_API_TOKEN` and map every domain to its
zone:

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['cloudflare']['zones'] = [
    'example.com' => 'ZONE_ID'
];
```

## Akamai

```bash
composer req b13/akamai
```

Credentials come from environment variables or an `.edgerc` file, chosen with
the extension setting `configType` of EXT:akamai. The CP code can be set per
site:

```yaml
settings:
  cdn:
    akamai_cpcode: "12345"
    akamai_auth_section: "superbowl_campaign"
```

## Writing Your Own Provider

Version 4 removed the built-in providers for Varnish, Fastly, Cloudflare, and
plain HTTP PURGE requests. For any other CDN or proxy, implement
`B13\Proxycachemanager\Provider\ProxyProviderInterface` and set your class as
`reverseProxyProvider`:

```php
use B13\Proxycachemanager\Provider\ProxyProviderInterface;
use Psr\Http\Message\ServerRequestInterface;

final class MyProxyProvider implements ProxyProviderInterface
{
    // Purge the given URLs, for example with an HTTP PURGE request each
    public function flushCacheForUrls(array $urls): void {}

    // Purge everything, $urls holds all tracked URLs
    public function flushAllUrls(array $urls = []): void {}

    // Return false to switch the provider off, for example on a local machine
    public function isActive(): bool
    {
        return true;
    }

    // Return false for requests the CDN does not cache
    public function shouldRequestBeMarkedAsCached(ServerRequestInterface $request): bool
    {
        return true;
    }
}
```
