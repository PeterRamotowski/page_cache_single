<?php

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Database\Connection;

/**
 * Service for validating paths against routes and aliases.
 */
class PathValidationService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * Constructs a PathValidationService.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Checks if a path matches a valid route.
   *
   * @param string $path
   *   The path to check (without language prefix).
   *
   * @return bool
   *   TRUE if the path matches a route, FALSE otherwise.
   */
  public function isValidRoute(string $path): bool {
    try {
      $exactMatch = $this->database->query(
        "SELECT 1 FROM {router} WHERE pattern_outline = :path LIMIT 1",
        [':path' => $path]
      )->fetchField();

      if ($exactMatch) {
        return TRUE;
      }

      $pathSegments = explode('/', trim($path, '/'));

      $sql = "SELECT pattern_outline FROM {router}
              WHERE pattern_outline != '/'
              AND pattern_outline LIKE :prefix ESCAPE '\\\\'
              LIMIT 50";

      $prefix = '/' . $this->escapeLikeWildcards($pathSegments[0] ?? '') . '%';
      $patterns = $this->database->query($sql, [':prefix' => $prefix])->fetchCol();

      foreach ($patterns as $pattern) {
        if ($this->pathMatchesPattern($path, $pattern)) {
          return TRUE;
        }
      }

      return FALSE;
    }
    catch (\Exception $e) {
      return TRUE;
    }
  }

  /**
   * Checks if a path matches a Drupal route pattern.
   *
   * @param string $path
   *   The path to check.
   * @param string $pattern
   *   The route pattern (pattern_outline from router table).
   *
   * @return bool
   *   TRUE if the path matches the pattern, FALSE otherwise.
   */
  protected function pathMatchesPattern(string $path, string $pattern): bool {
    $pathSegments = explode('/', trim($path, '/'));
    $patternSegments = explode('/', trim($pattern, '/'));

    if (count($pathSegments) !== count($patternSegments)) {
      return FALSE;
    }

    foreach ($patternSegments as $index => $patternSegment) {
      if ($patternSegment === '%') {
        continue;
      }

      if (!isset($pathSegments[$index]) || $pathSegments[$index] !== $patternSegment) {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
   * Escapes LIKE pattern wildcards in a string.
   *
   * @param string $string
   *   The string to escape.
   *
   * @return string
   *   The escaped string safe for use in LIKE patterns.
   */
  protected function escapeLikeWildcards(string $string): string {
    return addcslashes($string, '%_\\');
  }

  /**
   * Checks if a path matches a valid path alias.
   *
   * @param string $path
   *   The path to check (without language prefix).
   *
   * @return bool
   *   TRUE if the path matches an alias, FALSE otherwise.
   */
  public function isValidPathAlias(string $path): bool {
    try {
      $pathNoslash = rtrim($path, '/');

      $sql = "SELECT id FROM {path_alias} 
              WHERE alias IN (:alias1, :alias2)
              LIMIT 1";

      $result = $this->database->query($sql, [
        ':alias1' => urldecode($pathNoslash),
        ':alias2' => urldecode($path),
      ])->fetchField();

      return !empty($result);
    }
    catch (\Exception $e) {
      return TRUE;
    }
  }

}
