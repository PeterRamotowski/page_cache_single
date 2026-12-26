<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Builds deterministic cache keys for known-404 markers.
 */
class Known404CacheKeyBuilder {

  /**
   * The cache key prefix for known-404 markers.
   */
  public const PREFIX = 'page_cache_single:known_404:';

  /**
   * Builds a cache key for a known-404 marker.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured during page-cache lookup.
   *
   * @return string
   *   The marker cache key.
   */
  public function build(Request $request, ?string $request_format = NULL): string {
    $parts = [
      $request->getSchemeAndHttpHost(),
      $request->getPathInfo(),
      $request_format ?? '',
    ];

    return self::PREFIX . hash('sha256', implode('|', $parts));
  }

}
