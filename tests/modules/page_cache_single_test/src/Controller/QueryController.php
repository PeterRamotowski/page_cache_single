<?php

declare(strict_types=1);

namespace Drupal\page_cache_single_test\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Test controller with query-dependent cacheable output.
 */
class QueryController {

  /**
   * Returns query-dependent output.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   *
   * @return \Drupal\Core\Cache\CacheableResponse
   *   The cacheable response.
   */
  public function query(Request $request): CacheableResponse {
    $value = (string) $request->query->get('value', '');
    $response = new CacheableResponse('value: ' . $value);
    $response->addCacheableDependency((new CacheableMetadata())->addCacheContexts(['url.query_args:value']));

    return $response;
  }

}
