<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Contract;

use Symfony\Component\HttpFoundation\Request;

/**
 * Defines the contract for query-string policy implementations.
 */
interface QueryStringPolicyInterface {

  /**
   * Checks whether the configured policy allows canonical keys here.
   */
  public function applies(Request $request): bool;

  /**
   * Determines whether a path has explicitly query-insensitive output.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   *
   * @return bool
   *   TRUE if query strings may be collapsed for this path.
   */
  public function canCollapseQueryString(Request $request): bool;

  /**
   * Determines whether only some query parameters should be stripped.
   *
   * Returns TRUE when query-param filtering is active and removes at least
   * one parameter but not all of them.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   *
   * @return bool
   *   TRUE if a stripped-parameter cache ID should be used.
   */
  public function shouldStripQueryParams(Request $request): bool;

  /**
   * Returns the query parameters that remain after applying the param filter.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   *
   * @return array<string, mixed>
   *   The filtered query parameters.
   */
  public function getEffectiveQueryParams(Request $request): array;

}
