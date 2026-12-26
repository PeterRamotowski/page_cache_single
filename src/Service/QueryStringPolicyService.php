<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\page_cache_single\Contract\QueryStringPolicyInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Encapsulates query-string cache key policy.
 */
class QueryStringPolicyService implements QueryStringPolicyInterface {

  /**
   * Lazily cached settings config object.
   *
   * @var \Drupal\Core\Config\ImmutableConfig|null
   */
  private ?ImmutableConfig $settings = NULL;

  /**
   * Constructs a QueryStringPolicyService object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Returns the lazily-loaded settings config object.
   *
   * @return \Drupal\Core\Config\ImmutableConfig
   *   The settings config object.
   */
  private function getSettings(): ImmutableConfig {
    return $this->settings ??= $this->configFactory->get('page_cache_single.settings');
  }

  /**
   * {@inheritdoc}
   */
  public function canCollapseQueryString(Request $request): bool {
    if (!$request->query->all()) {
      return FALSE;
    }

    $config = $this->getSettings();

    if (!$config->get('collapse_query_strings')) {
      return FALSE;
    }

    $pathList = $config->get('path_list') ?? [];
    $pathListMode = $config->get('path_list_mode') ?? 'blacklist';
    $currentPath = $request->getPathInfo();

    if ($pathListMode === 'whitelist') {
      return in_array($currentPath, $pathList, TRUE);
    }

    // Blacklist mode: collapse query strings for all paths except those listed.
    return !in_array($currentPath, $pathList, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function shouldStripQueryParams(Request $request): bool {
    if (!$request->query->all()) {
      return FALSE;
    }

    $config = $this->getSettings();

    if (!$config->get('collapse_query_strings')) {
      return FALSE;
    }

    if (empty($config->get('query_param_list'))) {
      return FALSE;
    }

    $effectiveCount = count($this->getEffectiveQueryParams($request));
    $totalCount = count($request->query->all());

    return $effectiveCount > 0 && $effectiveCount < $totalCount;
  }

  /**
   * {@inheritdoc}
   */
  public function getEffectiveQueryParams(Request $request): array {
    $allParams = $request->query->all();
    $config = $this->getSettings();
    $paramList = $config->get('query_param_list') ?? [];

    if (empty($paramList)) {
      return $allParams;
    }

    $paramListMode = $config->get('query_param_list_mode') ?? 'blacklist';

    if ($paramListMode === 'blacklist') {
      return array_diff_key($allParams, array_flip($paramList));
    }

    // Whitelist mode: only parameters in the list are significant.
    return array_intersect_key($allParams, array_flip($paramList));
  }

}
