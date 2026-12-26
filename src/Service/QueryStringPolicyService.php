<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\page_cache_single\Contract\QueryStringPolicyInterface;
use Drupal\page_cache_single\Form\SettingsParser;
use Symfony\Component\HttpFoundation\Request;

/**
 * Encapsulates query-string cache key policy.
 */
class QueryStringPolicyService implements QueryStringPolicyInterface {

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
   * Checks the path before either kind of grouping.
   */
  public function applies(Request $request): bool {
    $config = $this->configFactory->get('page_cache_single.settings');
    $names = $config->get('query_param_list') ?? [];
    $paths = $config->get('path_list') ?? [];
    if (!$config->get('collapse_query_strings')
      || !is_array($paths) || !is_array($names) || array_filter($names, SettingsParser::isParameterName(...)) !== $names
      || !in_array($config->get('query_param_list_mode') ?? 'blacklist', ['blacklist', 'whitelist'], TRUE)) {
      return FALSE;
    }
    $listed = in_array($request->getPathInfo(), $paths, TRUE);
    return match ($config->get('path_list_mode')) {
      'whitelist' => $listed,
      'blacklist' => !$listed,
      default => FALSE,
    };
  }

  /**
   * {@inheritdoc}
   */
  public function canCollapseQueryString(Request $request): bool {
    return $request->query->count() > 0 && $this->applies($request) && !$this->getEffectiveQueryParams($request);
  }

  /**
   * {@inheritdoc}
   */
  public function shouldStripQueryParams(Request $request): bool {
    if (!$this->applies($request)) {
      return FALSE;
    }
    $count = count($this->getEffectiveQueryParams($request));
    return $count > 0 && $count < $request->query->count();
  }

  /**
   * {@inheritdoc}
   */
  public function getEffectiveQueryParams(Request $request): array {
    $allParams = $request->query->all();
    $config = $this->configFactory->get('page_cache_single.settings');
    $paramList = $config->get('query_param_list') ?? [];

    if (!is_array($paramList) || array_filter($paramList, SettingsParser::isParameterName(...)) !== $paramList) {
      return $allParams;
    }
    if (empty($paramList)) {
      return [];
    }

    $paramListMode = $config->get('query_param_list_mode') ?? 'blacklist';

    if ($paramListMode === 'blacklist') {
      return array_diff_key($allParams, array_flip($paramList));
    }

    // Whitelist mode: only parameters in the list are significant.
    return $paramListMode === 'whitelist'
      ? array_intersect_key($allParams, array_flip($paramList))
      : $allParams;
  }

}
