<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Contract;

/**
 * Defines the contract for not-found detection implementations.
 */
interface NotFoundDetectionInterface {

  /**
   * Determines if the given path corresponds to a 404 page.
   *
   * @param string $path
   *   The path to check.
   *
   * @return bool
   *   TRUE if the path is a 404, FALSE otherwise.
   */
  public function isPath404(string $path): bool;

}
