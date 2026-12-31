# How It Works

Whenever a cacheable frontend page is now called, the full URL is stored in a cache called "tx_proxy" automatically
(a derivative of the Typo3DatabaseBackend cache), tagged with the cache tags of the page. Whenever the cache is flushed,
the database table is emptied completely, additionally, the provider is told to purge all URLs.
If only a certain tag is removed, the purge call is made only to the relevant URLs that are stored in the cache.

The `tx_proxy` cache is in the cache groups `pages` and `proxy`, so it is flushed together with the page cache.

## Files

When a file or folder is replaced, renamed, moved, or deleted, or a file is added, the extension
purges the public URLs of the affected files as well, so the CDN does not keep delivering the old file.

When a folder is renamed or moved, only the files directly in that folder are purged, not the files in
its subfolders. The same applies when a deleted folder is moved to a recycler folder.
