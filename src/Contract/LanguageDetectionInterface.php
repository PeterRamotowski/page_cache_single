<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Contract;

/**
 * Defines the contract for language detection implementations.
 */
interface LanguageDetectionInterface {

  /**
   * Extracts the language prefix from the URL path.
   *
   * @param string $path
   *   The URL path to analyze.
   *
   * @return string
   *   The language prefix if found, or the default language code.
   */
  public function getLanguagePrefixFromPath(string $path): string;

  /**
   * Gets the site's default language code.
   *
   * @return string
   *   The default language code (e.g., 'en', 'pl').
   */
  public function getDefaultLanguageCode(): string;

  /**
   * Gets the configured language prefixes.
   *
   * @return array
   *   An array of language prefixes keyed by language code.
   */
  public function getLanguagePrefixes(): array;

  /**
   * Extracts the language code from the URL path.
   *
   * @param string $path
   *   The URL path to analyze.
   *
   * @return string
   *   The language code if found, or the default language code.
   */
  public function getLanguageCodeFromPath(string $path): string;

  /**
   * Removes the language prefix from the path if present.
   *
   * @param string $path
   *   The path to normalize.
   * @param string $languagePrefix
   *   The detected language prefix.
   *
   * @return string
   *   The normalized path without language prefix.
   */
  public function normalizePathByRemovingPrefix(string $path, string $languagePrefix): string;

}
