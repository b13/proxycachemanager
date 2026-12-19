# Backend

## Flushing the CDN Caches

By default all administrators can flush the CDN caches via the toolbar
on the top right corner of TYPO3's Backend.

To enable the button for non-admin editors, use this UserTsConfig option:

```
options.clearCache.proxy = 1
```

To explicitly disable the button for specific administrators, use this
UserTsConfig option:

```
options.clearCache.proxy = 0
```

## Backend Module

Enable `showBackendModule` in the extension configuration to get a module
under "Site". There you can purge a single URL at the CDN, or flush a cache tag,
which purges all tracked URLs with this tag.
