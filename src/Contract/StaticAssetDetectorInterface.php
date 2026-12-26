<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Contract;

/**
 * Defines the contract for static asset detector implementations.
 */
interface StaticAssetDetectorInterface {

  /**
   * Determines whether a path refers to a static asset.
   *
   * @param string $path
   *   The URL path to check.
   *
   * @return bool
   *   TRUE if the path refers to a static asset, FALSE otherwise.
   */
  public function isStaticAsset(string $path): bool;

}
