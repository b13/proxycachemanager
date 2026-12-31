# Installation

## Requirements

* TYPO3 v13.4 LTS or v14.3, PHP 8.3+
* A TYPO3 setup with cacheable content
* A CDN or reverse proxy (such as nginx or Varnish), and a provider for it, see [Providers](Providers.md)

## Installation

```bash
composer req b13/proxycachemanager
```

## Choosing a Provider

Proxy Cache Manager only tracks URLs. Purging them is the job of a provider.
Set the class of your provider in the extension configuration
(Admin Tools > Settings > Extension Configuration > proxycachemanager >
`reverseProxyProvider`), for example:

```
B13\CloudflareCDN\Provider\CloudflareProxyProvider
```

Without a provider, the extension does nothing: no URLs are tracked, and the
button to flush the CDN caches is not shown.

## Reverse Proxy Settings of TYPO3

Don't forget to set the according TYPO3 settings for using proxies, see
`$GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP']` and
`$GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyHeaderMultiValue']`.
