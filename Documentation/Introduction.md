# Introduction

This TYPO3 extension is a flexible and generic way to track the pages that are cached by a reverse proxy like
nginx or varnish, or any useful CDN.

By embracing TYPO3's Caching Framework this extension provides a new cache to track all pages outputted that are
"cacheable". When an editor changes content on a page, the page cache needs to be cleared - and the CDN / reverse proxy
needs to be informed that the cache is invalid. This is usually done via a HTTP PURGE request to the CDN / proxy server
or a custom API.

The benefits for that are that the editor does not need to worry why out-of-date information is still visible
on his/her website.

## Background

The extension was created taking all the great work from Andreas Gellhaus and Tom Rüther into account, as well
as `moc_varnish` and `cacheinfo` as great work before.
