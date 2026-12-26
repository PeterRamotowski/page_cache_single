# Page Cache Single

Page Cache Single reduces anonymous page-cache bloat by reusing a single
cached 404 response across known missing paths and optionally grouping
query-string variants on selected paths.

It extends Drupal core's Internal Page Cache so bot traffic and campaign
parameters (such as `utm_*`) do not create redundant `cache_page` entries,
while keeping query-sensitive pages and parameters distinct.

## Decide whether it fits

- **Good fit** — a generic 404 page and a landing page such as `/about`
  where campaign parameters only affect client-side analytics.
- **Keep distinct** — search results, pagination, filters, language selectors
  and any page whose content, links or response headers depend on a query.
- **Check the 404 template first.** A shared response may show another
  missing URL if your template prints the requested path. Leave sharing off
  if the response depends on the missing path.

## Install and configure

This branch targets Drupal 11.4 and later in the 11.x series and Drupal 12.
It requires core **Internal Page Cache** (`page_cache`).

**404 sharing starts enabled. Query grouping starts disabled.** If the
error page uses the requested URL in the body, links or headers, clear
**Share identical 404 responses** before serving traffic.

```sh
composer require drupal/page_cache_single
# If Drush is installed
vendor/bin/drush en page_cache page_cache_single
```

Without Drush, enable **Page Cache Single** on Drupal’s **Extend** page.

Open **Configuration → Development → Page Cache Single**
(`/admin/config/development/page-cache-single`). You need the
**Administer site configuration** permission.

### Group campaign links for one page

1. Check that `/about?utm_source=newsletter` and `/about?utm_source=partner`
   should show identical content, including links, metadata and headers.
2. Enable **Group query strings on selected paths**. Set **Path list mode** to
   **Whitelist** and put `/about` on its own line under **Paths**.
3. Leave **Query parameters** empty. Save and rebuild caches.
4. Visit both links as an anonymous visitor. Confirm the second response
   reuses the first. Check that two searches still show different results.

Paths match exactly. Include each language prefix and alias you want to
group. Omit the domain, query and fragment. **Blacklist** applies grouping
everywhere except the listed paths. An empty blacklist groups every path.

### How parameter filtering works

The path policy runs first. Excluded paths keep the full query. On selected
paths an empty parameter list ignores the entire query. To keep particular
parameters significant, enter one name per line and choose a mode.

| Query parameter list mode | Effect on a mixed query |
|---|---|
| Blacklist | Remove listed names and keep the others. |
| Whitelist | Keep listed names and remove the others. |

Use the top-level names Drupal receives. Enter `filters` for
`filters[color]` and `page_size` for `page.size`. Use letters A–Z or a–z,
digits, underscores and hyphens. An invalid imported name keeps the full
query significant until you correct the list.

For example, blacklisting `utm_source` keeps `page=2` significant in
`?page=2&utm_source=mail`. If filtering removes every parameter,
the module groups the request with other fully ignored queries on that path.

## What gets cached

Drupal core still decides whether a request and response are cacheable. With
404 sharing enabled, each cacheable query-free 404 stores a small marker in
the `data` cache bin with the original response's cache tags, and subsequent
requests for known missing paths reuse a single `page` cache entry keyed by
origin, language, and request format.

Maintained by [Piotr Ramotowski](https://www.drupal.org/u/ramotowski).
