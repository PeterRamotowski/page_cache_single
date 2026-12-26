<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Contract;

/**
 * Defines the contract for path validation implementations.
 */
interface PathValidationInterface {

  /**
   * Checks if a path matches a valid route.
   *
   * @param string $path
   *   The path to check (without language prefix).
   *
   * @return bool
   *   TRUE if the path matches a route, FALSE otherwise.
   */
  public function isValidRoute(string $path): bool;

  /**
   * Checks if a path matches a valid path alias.
   *
   * @param string $path
   *   The path to check (without language prefix).
   * @param string $langcode
   *   The path language code.
   *
   * @return bool
   *   TRUE if the path matches an alias, FALSE otherwise.
   */
  public function isValidPathAlias(string $path, string $langcode = 'und'): bool;

}
