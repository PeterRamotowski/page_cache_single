<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\StackMiddleware;

use Drupal\Core\Cache\Cache;
use Drupal\page_cache_single\Contract\CacheIdStrategyInterface;
use Drupal\page_cache_single\Contract\Known404RepositoryInterface;
use Drupal\page_cache\StackMiddleware\PageCache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\PageCache\RequestPolicyInterface;
use Drupal\Core\PageCache\ResponsePolicyInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Extends the PageCache middleware to handle known 404 pages differently.
 *
 * Known 404 responses are cached under one path-independent CID per host,
 * language, and request format. Other requests use Drupal core's full request
 * URI CID unless an administrator explicitly marks a path query-insensitive.
 */
class PageCacheSingle extends PageCache {

  /**
   * The cache ID strategy service.
   *
   * @var \Drupal\page_cache_single\Contract\CacheIdStrategyInterface
   */
  protected CacheIdStrategyInterface $cacheIdStrategy;

  /**
   * The known 404 repository.
   *
   * @var \Drupal\page_cache_single\Contract\Known404RepositoryInterface
   */
  protected Known404RepositoryInterface $known404;

  /**
   * The request format captured before routing mutates the request.
   *
   * @var string|null
   */
  protected ?string $cacheIdRequestFormat = NULL;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    \Closure $http_kernel,
    CacheBackendInterface $cache,
    RequestPolicyInterface $request_policy,
    ResponsePolicyInterface $response_policy,
    CacheIdStrategyInterface $cacheIdStrategy,
    Known404RepositoryInterface $known404,
  ) {
    parent::__construct($http_kernel, $cache, $request_policy, $response_policy);
    $this->cacheIdStrategy = $cacheIdStrategy;
    $this->known404 = $known404;
  }

  /**
   * {@inheritdoc}
   */
  public function handle(Request $request, $type = self::MAIN_REQUEST, $catch = TRUE): Response {
    if ($type === static::MAIN_REQUEST) {
      // The parent property is untyped and checked with isset(), so NULL
      // resets the cache ID between main requests.
      // @phpstan-ignore assign.propertyType
      $this->cid = NULL;
      $this->cacheIdRequestFormat = NULL;
    }

    return parent::handle($request, $type, $catch);
  }

  /**
   * {@inheritdoc}
   */
  protected function getCacheId(Request $request): string {
    if (!isset($this->cid)) {
      $this->cacheIdRequestFormat = $request->getRequestFormat(NULL);
      $this->cid = $this->cacheIdStrategy->getCacheId($request, $this->cacheIdRequestFormat);
    }

    return $this->cid;
  }

  /**
   * {@inheritdoc}
   */
  protected function set(Request $request, Response $response, $expire, array $tags) {
    // Delegate the shared-404 storage decision to the strategy.
    $tags = Cache::mergeTags($tags, ['config:page_cache_single.settings']);
    if ($this->cacheIdStrategy->shouldUseShared404Storage($request, $response)) {
      $this->known404->markMissing($request, $this->cacheIdRequestFormat, $expire, $tags);
      $this->cache->set(
        $this->cacheIdStrategy->buildShared404CacheId($request, $this->cacheIdRequestFormat),
        $response,
        $expire,
        Cache::mergeTags($tags, ['4xx-response', 'routes'])
      );
      return;
    }

    if (!$response->isClientError()) {
      $this->known404->clear($request, $this->cacheIdRequestFormat);
    }

    if (isset($this->cid) && $this->cacheIdStrategy->isShared404CacheId($request, $this->cacheIdRequestFormat, $this->cid)) {
      $this->cid = $this->cacheIdStrategy->buildCoreCacheId($request, $this->cacheIdRequestFormat);
    }

    parent::set($request, $response, $expire, $tags);
  }

}
