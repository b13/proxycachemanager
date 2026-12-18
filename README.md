# Proxy Cache Manager for TYPO3—Keep Your CDN in Sync With Your Content

> 📖 **Full documentation:** [b13.com/typo3-extensions/proxycachemanager/documentation](https://b13.com/typo3-extensions/proxycachemanager/documentation?utm_source=readme&utm_medium=referral&utm_campaign=proxycachemanager)

This TYPO3 extension is a flexible and generic way to track the pages that are cached by a reverse proxy like
nginx or varnish, or any useful CDN. When an editor changes content, it tells the CDN which URLs are out of
date, so the editor does not need to worry why out-of-date information is still visible on the website.

Providers for these CDNs are available:

* Cloudflare CDN ([b13/cloudflare-cdn](https://github.com/b13/cloudflare-cdn))
* Akamai CDN ([b13/akamai](https://github.com/b13/akamai))

## Compatibility

TYPO3 v13.4 LTS and v14.3, PHP 8.3+. See [UPGRADE.md](UPGRADE.md) when updating from an older version.

## Installation

```bash
composer req b13/proxycachemanager
```

Then set the class of your provider in the extension configuration (`reverseProxyProvider`). Without a provider,
the extension does nothing.

## Documentation

The [documentation on b13.com](https://b13.com/typo3-extensions/proxycachemanager/documentation?utm_source=readme&utm_medium=referral&utm_campaign=proxycachemanager)
covers the providers, writing a provider of your own, how URLs and files are purged, and the backend.
The same chapters are in the [Documentation](Documentation/Index.md) folder.

## Credits

Proxy Cache Manager is maintained by [b13 GmbH](https://b13.com/?utm_source=readme&utm_medium=referral&utm_campaign=proxycachemanager), Stuttgart, Germany.

The extension was created taking all the great work from Andreas Gellhaus and Tom Rüther into account, as well
as `moc_varnish` and `cacheinfo` as great work before.

[Read the Proxy Cache Manager documentation on b13.com](https://b13.com/typo3-extensions/proxycachemanager/documentation?utm_source=readme&utm_medium=referral&utm_campaign=proxycachemanager) or
[find more TYPO3 extensions we have developed](https://b13.com/typo3-extensions?utm_source=readme&utm_medium=referral&utm_campaign=proxycachemanager)
that help us deliver value in client projects. As part of our work, we focus on
testing and best practices to ensure long-term performance, reliability, and
results in all our code.
