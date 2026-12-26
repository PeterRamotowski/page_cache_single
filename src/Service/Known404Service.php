<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\page_cache_single\Contract\Known404RepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tracks paths that have produced an actual 404 response.
 */
class Known404Service implements Known404RepositoryInterface {

  /**
   * Constructs a Known404Service object.
   *
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache
   *   The cache backend used for known-404 markers.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger channel.
   * @param \Drupal\page_cache_single\Service\Known404CacheKeyBuilder $keyBuilder
   *   The cache key builder.
   */
  public function __construct(
    protected CacheBackendInterface $cache,
    protected LoggerInterface $logger,
    protected Known404CacheKeyBuilder $keyBuilder,
  ) {
  }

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
  public function isKnownMissing(Request $request, ?string $request_format = NULL): bool {
    try {
      $cache = $this->cache->get($this->keyBuilder->build($request, $request_format));
      return $cache !== FALSE && $cache->data === TRUE;
    }
    catch (\Throwable $e) {
      $this->logger->warning(
            'Known 404 lookup failed for @path: @message', [
              '@path' => $request->getPathInfo(),
              '@message' => $e->getMessage(),
            ]
        );
      return FALSE;
    }
  }

  /**
   * Marks the request path as known missing.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured during page-cache lookup.
   * @param int $expire
   *   The Unix timestamp when the corresponding shared 404 response expires.
   */
  public function markMissing(Request $request, ?string $request_format, int $expire): void {
    try {
      $this->cache->set(
            $this->keyBuilder->build($request, $request_format),
            TRUE,
            $expire,
            ['4xx-response', 'routes']
        );
    }
    catch (\Throwable $e) {
      $this->logger->warning(
            'Known 404 marker write failed for @path: @message', [
              '@path' => $request->getPathInfo(),
              '@message' => $e->getMessage(),
            ]
        );
    }
  }

  /**
   * Clears the known-missing marker for a request path.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured during page-cache lookup.
   */
  public function clear(Request $request, ?string $request_format = NULL): void {
    try {
      $this->cache->delete($this->keyBuilder->build($request, $request_format));
    }
    catch (\Throwable $e) {
      $this->logger->warning(
            'Known 404 marker clear failed for @path: @message', [
              '@path' => $request->getPathInfo(),
              '@message' => $e->getMessage(),
            ]
        );
    }
  }

}
