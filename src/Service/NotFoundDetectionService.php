<?php

namespace Drupal\page_cache_single\Service;

/**
 * Service for detecting 404 (Not Found) paths.
 */
class NotFoundDetectionService {

  /**
   * Static file extensions that should never be treated as 404.
   *
   * @var array
   */
  protected static array $staticFileExtensions = [
    'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico',
    'woff', 'woff2', 'ttf', 'eot', 'otf',
    'pdf', 'zip', 'gz', 'tar', 'rar',
    'mp3', 'mp4', 'webm', 'ogg', 'wav',
    'xml', 'json', 'txt', 'map',
  ];

  /**
   * The language detection service.
   *
   * @var \Drupal\page_cache_single\Service\LanguageDetectionService
   */
  protected LanguageDetectionService $languageDetection;

  /**
   * The path validation service.
   *
   * @var \Drupal\page_cache_single\Service\PathValidationService
   */
  protected PathValidationService $pathValidation;

  /**
   * Constructs a NotFoundDetectionService.
   *
   * @param \Drupal\page_cache_single\Service\LanguageDetectionService $languageDetection
   *   The language detection service.
   * @param \Drupal\page_cache_single\Service\PathValidationService $pathValidation
   *   The path validation service.
   */
  public function __construct(
    LanguageDetectionService $languageDetection,
    PathValidationService $pathValidation,
  ) {
    $this->languageDetection = $languageDetection;
    $this->pathValidation = $pathValidation;
  }

  /**
   * Determines if the given path corresponds to a 404 page.
   *
   * @param string $path
   *   The path to check.
   *
   * @return bool
   *   TRUE if the path is a 404, FALSE otherwise.
   */
  public function isPath404(string $path): bool {
    if ($path === '/') {
      return FALSE;
    }

    if ($this->isStaticFilePath($path)) {
      return FALSE;
    }

    $languagePrefix = $this->languageDetection->getLanguagePrefixFromPath($path);
    $normalizedPath = $this->languageDetection->normalizePathByRemovingPrefix($path, $languagePrefix);

    if ($normalizedPath === '/') {
      return FALSE;
    }

    if ($this->pathValidation->isValidRoute($normalizedPath)) {
      return FALSE;
    }

    if ($this->pathValidation->isValidPathAlias($normalizedPath)) {
      return FALSE;
    }

    return TRUE;
  }

  /**
   * Checks if the path is for a static file (CSS, JS, images, etc.).
   *
   * @param string $path
   *   The path to check.
   *
   * @return bool
   *   TRUE if the path is for a static file, FALSE otherwise.
   */
  protected function isStaticFilePath(string $path): bool {
    $staticDirs = ['/sites/', '/core/assets/', '/themes/', '/modules/'];
    foreach ($staticDirs as $dir) {
      if (str_contains($path, $dir)) {
        return TRUE;
      }
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($extension !== '' && in_array($extension, self::$staticFileExtensions, TRUE)) {
      return TRUE;
    }

    return FALSE;
  }

}
