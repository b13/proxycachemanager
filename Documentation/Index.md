# Proxy Cache Manager for TYPO3

Proxy Cache Manager keeps a CDN or reverse proxy in sync with TYPO3. It
remembers every cacheable page URL TYPO3 delivers, and when an editor changes
content, it tells the CDN exactly which URLs are out of date.

## Compatibility

TYPO3 v13.4 LTS and v14.3, PHP 8.3+. Upgrade notes for every major version are
in [UPGRADE.md](../UPGRADE.md).

## Contents

| Chapter | What It Covers |
|---|---|
| [Introduction](Introduction.md) | What the extension does and why editors don't have to think about the CDN anymore |
| [Installation](Installation.md) | Composer, choosing a provider, reverse proxy settings of TYPO3 |
| [Providers](Providers.md) | Cloudflare and Akamai adapters, and writing a provider of your own |
| [How It Works](HowItWorks.md) | The `tx_proxy` cache, cache tags, and files that are purged |
| [Backend](Backend.md) | The "Flush CDN cache" entry in the cache menu, who sees it, and the backend module |

## Where to Start

**Setting it up for the first time?** Read [Installation](Installation.md),
then the section of your CDN in [Providers](Providers.md).

**Using nginx, Varnish, or another CDN?** Since version 4, the extension ships
no HTTP purge provider of its own. Read
[Writing Your Own Provider](Providers.md#writing-your-own-provider).
