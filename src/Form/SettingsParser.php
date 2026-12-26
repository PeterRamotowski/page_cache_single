<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Form;

/**
 * Utility for parsing multi-line textarea configuration values.
 */
final class SettingsParser {

  /**
   * Checks for a top-level name preserved by PHP query parsing.
   */
  public static function isParameterName(mixed $name): bool {
    return is_string($name) && preg_match('/^[a-zA-Z0-9_-]+$/D', $name) === 1;
  }

  /**
   * Parses a raw textarea value into a list of trimmed, non-empty lines.
   *
   * @param string $raw
   *   Raw textarea content.
   *
   * @return list<string>
   *   Parsed, trimmed, non-empty lines.
   */
  public static function parseLines(string $raw): array {
    $lines = preg_split('/\R/', $raw) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static fn(string $line): bool => $line !== ''));
  }

}
