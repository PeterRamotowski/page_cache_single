<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\page_cache_single\Contract\StaticAssetDetectorInterface;

/**
 * Identifies requests for static files that should never be treated as 404.
 */
class StaticAssetDetector implements StaticAssetDetectorInterface {

  /**
   * Path prefixes that indicate static assets.
   *
   * @var list<string>
   */
  private array $staticDirectories;

  /**
   * File extensions that indicate static assets.
   *
   * @var list<string>
   */
  private array $staticExtensions;

  /**
   * Constructs a StaticAssetDetector.
   *
   * @param list<string> $staticDirectories
   *   Path prefixes that indicate static assets. Defaults to standard Drupal
   *   directories when empty.
   * @param list<string> $staticExtensions
   *   File extensions that indicate static assets. Defaults to a standard set
   *   when empty.
   */
  public function __construct(
    array $staticDirectories = [],
    array $staticExtensions = [],
  ) {
    $this->staticDirectories = $staticDirectories ?: [
      '/sites/',
      '/core/',
      '/themes/',
      '/modules/',
      '/libraries/',
    ];
    $this->staticExtensions = $staticExtensions ?: [
      'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico',
      'woff', 'woff2', 'ttf', 'eot', 'otf',
      'pdf', 'zip', 'gz', 'tar', 'rar',
      'mp3', 'mp4', 'webm', 'ogg', 'wav',
      'xml', 'json', 'txt', 'map',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isStaticAsset(string $path): bool {
    foreach ($this->staticDirectories as $dir) {
      if (str_starts_with($path, $dir)) {
        return TRUE;
      }
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    return $extension !== '' && in_array($extension, $this->staticExtensions, TRUE);
  }

}
