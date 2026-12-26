<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Contract;

use Symfony\Component\HttpFoundation\Request;

/**
 * Defines the contract for known-404 repository implementations.
 */
interface Known404RepositoryInterface {

  /**
   * Determines whether the request path is known to be missing.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured during page-cache lookup.
   *
   * @return bool
   *   TRUE if the path has an active known-404 marker.
   */
  public function isKnownMissing(Request $request, ?string $request_format = NULL): bool;

  /**
   * Marks the request path as known missing.
   */
  public function markMissing(Request $request, ?string $request_format, int $expire, array $tags = []): void;

  /**
   * Clears the known-missing marker for a request path.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured during page-cache lookup.
   */
  public function clear(Request $request, ?string $request_format = NULL): void;

}
