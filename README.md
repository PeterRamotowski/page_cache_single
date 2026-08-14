Page Cache Single uses a shared cache entry for proven 404 pages and can
collapse query strings for explicitly configured query-insensitive paths
(for anonymous users). This reduces the size of the cache_page database table
without collapsing query-sensitive content.

This module is useful for sites that receive many anonymous 404 requests or
have specific anonymous pages that are known not to display different content
based on query strings.

For a full description of the module, visit the
[project page](https://www.drupal.org/project/page_cache_single).

Submit bug reports and feature suggestions, or track changes in the
[issue queue](https://www.drupal.org/project/issues/page_cache_single).

## Requirements

Page Cache Single module requires Drupal core Internal Page Cache module
enabled.

## Installation

Install as you would normally install a contributed Drupal module.
For further information, see [Installing Drupal Modules](https://www.drupal.org/docs/extending-drupal/installing-drupal-modules).

## Configuration

Enable the module at Administration > Extend > Performance and scalability.

Page Cache Single module works for anonymous 404 responses without additional
configuration.

Query-string collapsing for anonymous page cache hits is managed through the
admin UI at **Administration > Configuration > Development > Page Cache Single**.
The following options are available:

- **Ignore query strings globally** – enabled by default. When checked, anonymous
  cache entries are served regardless of query string parameters.
- **Path list mode** – controls how the path list is applied:
  - *Blacklist* (default) – query strings are ignored everywhere *except* the
    listed paths.
  - *Whitelist* – query strings are ignored *only* for the listed paths.
- **Paths** – one absolute path per line (e.g. `/about`).
