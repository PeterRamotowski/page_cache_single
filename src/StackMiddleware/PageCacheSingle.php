<?php

namespace Drupal\page_cache_single\StackMiddleware;

use Drupal\page_cache_single\Service\LanguageDetectionService;
use Drupal\page_cache_single\Service\NotFoundDetectionService;
use Drupal\page_cache\StackMiddleware\PageCache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\PageCache\RequestPolicyInterface;
use Drupal\Core\PageCache\ResponsePolicyInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Extends the PageCache middleware to handle 404 pages differently.
 *
 * This class customizes the caching behavior for 404 pages in Drupal.
 * It ensures that 404 pages are cached separately from other pages
 * by generating unique cache IDs for them. This is useful for improving
 * performance and minimizing the size of the cache_page database table.
 */
class PageCacheSingle extends PageCache {

  /**
   * The language detection service.
   *
   * @var \Drupal\page_cache_single\Service\LanguageDetectionService
   */
  protected LanguageDetectionService $languageDetection;

  /**
   * The not found detection service.
   *
   * @var \Drupal\page_cache_single\Service\NotFoundDetectionService
   */
  protected NotFoundDetectionService $notFoundDetection;

  /**
   * A flag to track if the cache ID has been computed.
   *
   * @var bool
   */
  protected bool $cidComputed = FALSE;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    HttpKernelInterface $http_kernel,
    CacheBackendInterface $cache,
    RequestPolicyInterface $request_policy,
    ResponsePolicyInterface $response_policy,
    LanguageDetectionService $languageDetection,
    NotFoundDetectionService $notFoundDetection,
  ) {
    parent::__construct($http_kernel, $cache, $request_policy, $response_policy);
    $this->languageDetection = $languageDetection;
    $this->notFoundDetection = $notFoundDetection;
  }

  /**
   * {@inheritdoc}
   */
  protected function getCacheId(Request $request) {
    if ($this->cidComputed) {
      return $this->cid;
    }

    $path = $request->getPathInfo();
    $languagePrefix = $this->languageDetection->getLanguagePrefixFromPath($path);

    if ($this->notFoundDetection->isPath404($path)) {
      $cid_parts = [
        $request->getSchemeAndHttpHost(),
        '404',
        $languagePrefix,
      ];
    }
    else {
      $cid_parts = [
        $request->getSchemeAndHttpHost() . $path,
        $request->getRequestFormat(NULL),
        $languagePrefix,
      ];
    }

    $this->cid = implode(':', array_filter($cid_parts, fn($part) => $part !== NULL && $part !== ''));
    $this->cidComputed = TRUE;
    return $this->cid;
  }

}
