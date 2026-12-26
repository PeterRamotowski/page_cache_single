<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Config\StorageInterface;
use Drupal\Core\Language\LanguageDefault;
use Drupal\page_cache_single\Contract\LanguageDetectionInterface;
use Psr\Log\LoggerInterface;

/**
 * Service for detecting language prefixes and default language configuration.
 */
class LanguageDetectionService implements LanguageDetectionInterface {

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
   * @param \Drupal\Core\Config\StorageInterface $configStorage
   *   The config storage.
   * @param \Drupal\Core\Language\LanguageDefault|null $languageDefault
   *   The default language service.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger channel.
   */
  public function __construct(
    protected StorageInterface $configStorage,
    protected ?LanguageDefault $languageDefault,
    protected LoggerInterface $logger,
  ) {}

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

    if ($this->languageDefault !== NULL) {
      $this->defaultLanguageCode = $this->languageDefault->get()->getId();
      return $this->defaultLanguageCode;
    }

    try {
      $config = $this->configStorage->read('system.site') ?: [];
      foreach (['default_langcode', 'langcode'] as $key) {
        if (isset($config[$key]) && is_string($config[$key]) && $config[$key] !== '') {
          $this->defaultLanguageCode = $config[$key];
          return $this->defaultLanguageCode;
        }
      }
    }
    catch (\Throwable $e) {
      $this->logger->warning('Failed to read site language config: @message', [
        '@message' => $e->getMessage(),
      ]);
    }

    $this->defaultLanguageCode = 'en';
    return $this->defaultLanguageCode;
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
      $config = $this->configStorage->read('language.negotiation') ?: [];
      if (isset($config['url']['prefixes']) && is_array($config['url']['prefixes'])) {
        $this->languagePrefixes = $config['url']['prefixes'];
        return $this->languagePrefixes;
      }
    }
    catch (\Throwable $e) {
      $this->logger->warning('Failed to read language negotiation config: @message', [
        '@message' => $e->getMessage(),
      ]);
    }

    $this->languagePrefixes = [];
    return [];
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
  public function getLanguageCodeFromPath(string $path): string {
    if ($path === '/') {
      return $this->getDefaultLanguageCode();
    }

    foreach ($this->getLanguagePrefixes() as $langcode => $prefix) {
      if (!is_string($prefix) || $prefix === '') {
        continue;
      }

      if (str_starts_with($path, '/' . $prefix . '/') || $path === '/' . $prefix) {
        return (string) $langcode;
      }
    }

    return $this->getDefaultLanguageCode();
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
