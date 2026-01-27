<?php

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Database\Connection;

/**
 * Service for detecting language prefixes and default language configuration.
 */
class LanguageDetectionService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * Cached default language code.
   *
   * @var string|null
   */
  protected ?string $defaultLanguageCode = NULL;

  /**
   * Cached language prefixes.
   *
   * @var array|null
   */
  protected ?array $languagePrefixes = NULL;

  /**
   * Constructs a LanguageDetectionService.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Extracts the language code from the URL path.
   *
   * @param string $path
   *   The URL path to analyze.
   *
   * @return string
   *   The language code if found, or the default language code.
   */
  public function getLanguagePrefixFromPath(string $path): string {
    if ($path === '/') {
      return $this->getDefaultLanguageCode();
    }

    $prefixes = $this->getLanguagePrefixes();

    foreach ($prefixes as $prefix) {
      if (!empty($prefix) && (str_starts_with($path, '/' . $prefix . '/') || $path === '/' . $prefix)) {
        return $prefix;
      }
    }

    return $this->getDefaultLanguageCode();
  }

  /**
   * Gets the site's default language code.
   *
   * @return string
   *   The default language code (e.g., 'en', 'pl').
   */
  public function getDefaultLanguageCode(): string {
    if ($this->defaultLanguageCode !== NULL) {
      return $this->defaultLanguageCode;
    }

    try {
      $sql = "SELECT data FROM {config} WHERE name = 'system.site'";
      $result = $this->database->query($sql)->fetchField();

      if ($result && is_string($result)) {
        $config = unserialize($result, ['allowed_classes' => FALSE]);

        if (is_array($config) && isset($config['default_langcode'])) {
          $langcode = $config['default_langcode'];
          if (is_string($langcode) && !empty($langcode)) {
            $this->defaultLanguageCode = $langcode;
            return $langcode;
          }
        }
      }
    }
    catch (\Exception $e) {
    }

    $this->defaultLanguageCode = 'en';
    return 'en';
  }

  /**
   * Gets the configured language prefixes.
   *
   * @return array
   *   An array of language prefixes.
   */
  public function getLanguagePrefixes(): array {
    if ($this->languagePrefixes !== NULL) {
      return $this->languagePrefixes;
    }

    try {
      $sql = "SELECT data FROM {config} WHERE name = 'language.negotiation'";
      $result = $this->database->query($sql)->fetchField();

      if ($result && is_string($result)) {
        $config = unserialize($result, ['allowed_classes' => FALSE]);

        if (is_array($config) && isset($config['url']['prefixes']) && is_array($config['url']['prefixes'])) {
          $this->languagePrefixes = $config['url']['prefixes'];
          return $this->languagePrefixes;
        }
      }
    }
    catch (\Exception $e) {
    }

    $this->languagePrefixes = [];
    return [];
  }

  /**
   * Removes language prefix from the path if present.
   *
   * @param string $path
   *   The path to normalize.
   * @param string $languagePrefix
   *   The detected language prefix.
   *
   * @return string
   *   The normalized path without language prefix.
   */
  public function normalizePathByRemovingPrefix(string $path, string $languagePrefix): string {
    if ($languagePrefix === '' || $languagePrefix === $this->getDefaultLanguageCode()) {
      return $path;
    }

    $prefixWithSlash = '/' . $languagePrefix;

    if ($path === $prefixWithSlash) {
      return '/';
    }

    if (str_starts_with($path, $prefixWithSlash . '/')) {
      $normalizedPath = substr($path, strlen($prefixWithSlash));
      return $normalizedPath === '' ? '/' : $normalizedPath;
    }

    return $path;
  }

}
