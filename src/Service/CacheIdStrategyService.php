<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\page_cache_single\Contract\CacheIdStrategyInterface;
use Drupal\page_cache_single\Contract\Known404RepositoryInterface;
use Drupal\page_cache_single\Contract\LanguageDetectionInterface;
use Drupal\page_cache_single\Contract\QueryStringPolicyInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Builds page-cache IDs according to Page Cache Single policy.
 */
class CacheIdStrategyService implements CacheIdStrategyInterface {

  /**
   * Constructs a CacheIdStrategyService object.
   */
  public function __construct(
    protected LanguageDetectionInterface $languageDetection,
    protected Known404RepositoryInterface $known404,
    protected QueryStringPolicyInterface $queryStringPolicy,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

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
  public function getCacheId(Request $request, ?string $request_format = NULL): string {
    if ($this->canUseShared404Cid($request, $request_format)) {
      return $this->buildShared404CacheId($request, $request_format);
    }

    // Apply the same representation even if this particular request
    // contains no campaign parameters.
    if ($this->queryStringPolicy->applies($request)) {
      return $this->buildStrippedQueryCacheId($request, $request_format);
    }

    return $this->buildCoreCacheId($request, $request_format);
  }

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
  public function buildCoreCacheId(Request $request, ?string $request_format = NULL): string {
    return implode(':', [
      $request->getSchemeAndHttpHost() . $request->getRequestUri(),
      $request_format,
    ]);
  }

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
  public function buildShared404CacheId(Request $request, ?string $request_format = NULL): string {
    return $this->buildFilteredCacheId([
      $request->getSchemeAndHttpHost(),
      '404',
      $this->languageDetection->getLanguageCodeFromPath($request->getPathInfo()),
      $request_format,
    ]);
  }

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
  public function isShared404CacheId(Request $request, ?string $request_format, string $cache_id): bool {
    return $cache_id === $this->buildShared404CacheId($request, $request_format);
  }

  /**
   * {@inheritdoc}
   */
  public function shouldUseShared404Storage(Request $request, Response $response): bool {
    return ($this->configFactory->get('page_cache_single.settings')->get('share_404') ?? TRUE)
      && !$request->query->all() && $response->getStatusCode() === 404;
  }

  /**
   * Determines whether a request can use the shared known-404 CID.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured before routing mutates the request.
   *
   * @return bool
   *   TRUE if the request can use the shared known-404 CID.
   */
  protected function canUseShared404Cid(Request $request, ?string $request_format = NULL): bool {
    return ($this->configFactory->get('page_cache_single.settings')->get('share_404') ?? TRUE)
      && !$request->query->all() && $this->known404->isKnownMissing($request, $request_format);
  }

  /**
   * Builds a cache ID using only the effective query parameters.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   * @param string|null $request_format
   *   The request format captured before routing mutates the request.
   *
   * @return string
   *   The cache ID.
   */
  protected function buildStrippedQueryCacheId(Request $request, ?string $request_format = NULL): string {
    $effectiveParams = $this->queryStringPolicy->getEffectiveQueryParams($request);
    ksort($effectiveParams);

    $uri = $request->getSchemeAndHttpHost() . $request->getBaseUrl() . $request->getPathInfo();
    if (!empty($effectiveParams)) {
      $uri .= '?' . http_build_query($effectiveParams);
    }

    return implode(':', [
      'page_cache_single',
      $uri,
      $request_format,
      $this->languageDetection->getLanguageCodeFromPath($request->getPathInfo()),
    ]);
  }

  /**
   * Builds a cache ID while dropping empty optional parts.
   *
   * @param array $parts
   *   Cache ID parts.
   *
   * @return string
   *   The cache ID.
   */
  protected function buildFilteredCacheId(array $parts): string {
    return implode(':', array_filter($parts, static fn($part) => $part !== NULL && $part !== ''));
  }

}
