<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\page_cache_single\Contract\LanguageDetectionInterface;
use Drupal\page_cache_single\Contract\NotFoundDetectionInterface;
use Drupal\page_cache_single\Contract\PathValidationInterface;
use Drupal\page_cache_single\Contract\StaticAssetDetectorInterface;
use Psr\Log\LoggerInterface;

/**
 * Service for detecting 404 (Not Found) paths.
 */
class NotFoundDetectionService implements NotFoundDetectionInterface {

  /**
   * The language detection service.
   *
   * @var \Drupal\page_cache_single\Contract\LanguageDetectionInterface
   */
  protected LanguageDetectionInterface $languageDetection;

  /**
   * The path validation service.
   *
   * @var \Drupal\page_cache_single\Contract\PathValidationInterface
   */
  protected PathValidationInterface $pathValidation;

  /**
   * The static asset detector.
   *
   * @var \Drupal\page_cache_single\Contract\StaticAssetDetectorInterface
   */
  protected StaticAssetDetectorInterface $staticAssetDetector;

  /**
   * The logger channel.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected LoggerInterface $logger;

  /**
   * Constructs a NotFoundDetectionService.
   *
   * @param \Drupal\page_cache_single\Contract\LanguageDetectionInterface $languageDetection
   *   The language detection service.
   * @param \Drupal\page_cache_single\Contract\PathValidationInterface $pathValidation
   *   The path validation service.
   * @param \Drupal\page_cache_single\Contract\StaticAssetDetectorInterface $staticAssetDetector
   *   The static asset detector.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger channel.
   */
  public function __construct(
    LanguageDetectionInterface $languageDetection,
    PathValidationInterface $pathValidation,
    StaticAssetDetectorInterface $staticAssetDetector,
    LoggerInterface $logger,
  ) {
    $this->languageDetection = $languageDetection;
    $this->pathValidation = $pathValidation;
    $this->staticAssetDetector = $staticAssetDetector;
    $this->logger = $logger;
  }

  /**
   * {@inheritdoc}
   */
  public function isPath404(string $path): bool {
    try {
      if ($path === '/') {
        return FALSE;
      }

      if ($this->staticAssetDetector->isStaticAsset($path)) {
        return FALSE;
      }

      $languagePrefix = $this->languageDetection->getLanguagePrefixFromPath($path);
      $langcode = $this->languageDetection->getLanguageCodeFromPath($path);
      $normalizedPath = $this->languageDetection->normalizePathByRemovingPrefix($path, $languagePrefix);

      if ($normalizedPath === '/') {
        return FALSE;
      }

      if ($this->pathValidation->isValidRoute($normalizedPath)) {
        return FALSE;
      }

      if ($this->pathValidation->isValidPathAlias($normalizedPath, $langcode)) {
        return FALSE;
      }

      return TRUE;
    }
    catch (\Throwable $e) {
      $this->logger->warning('404 detection disabled for @path: @message', [
        '@path' => $path,
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

}
