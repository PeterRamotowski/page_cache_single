<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Contract;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defines the contract for page-cache ID strategy implementations.
 */
interface CacheIdStrategyInterface {

  /**
   * Gets the page-cache ID for a request.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured before routing mutates the request.
   *
   * @return string
   *   The cache ID.
   */
  public function getCacheId(Request $request, ?string $request_format = NULL): string;

  /**
   * Builds Drupal core's safe page-cache ID.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured before routing mutates the request.
   *
   * @return string
   *   The core-compatible cache ID.
   */
  public function buildCoreCacheId(Request $request, ?string $request_format = NULL): string;

  /**
   * Builds the shared 404 cache ID.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured before routing mutates the request.
   *
   * @return string
   *   The shared 404 cache ID.
   */
  public function buildShared404CacheId(Request $request, ?string $request_format = NULL): string;

  /**
   * Determines whether a cache ID is the shared 404 ID for this request.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured before routing mutates the request.
   * @param string $cache_id
   *   The cache ID to compare.
   *
   * @return bool
   *   TRUE if the cache ID is the shared 404 cache ID.
   */
  public function isShared404CacheId(Request $request, ?string $request_format, string $cache_id): bool;

  /**
   * Determines whether the response should be stored under the shared 404 key.
   *
   * Centralizes the decision that was previously scattered across the
   * middleware.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param \Symfony\Component\HttpFoundation\Response $response
   *   The response.
   *
   * @return bool
   *   TRUE if the response should be stored under the shared 404 cache key.
   */
  public function shouldUseShared404Storage(Request $request, Response $response): bool;

}
