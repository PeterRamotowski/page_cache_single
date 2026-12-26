<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Provides help hook implementations for the Page Cache Single module.
 */
final class HelpHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $routeName, RouteMatchInterface $routeMatch): array {
    if ($routeName !== 'help.page.page_cache_single') {
      return [];
    }

    return [
      'about_heading' => [
        '#type' => 'html_tag',
        '#tag' => 'h3',
        '#value' => $this->t('About'),
      ],
      'about' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Uses a shared cache entry for proven 404 pages and supports explicitly configured query-insensitive paths for anonymous users. This reduces cache_page table growth while preserving Drupal page cache correctness.'),
      ],
    ];
  }

}
