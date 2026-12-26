<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure Page Cache Single settings.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'page_cache_single_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['page_cache_single.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('page_cache_single.settings');

    $form['share_404'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Share identical 404 responses'),
      '#description' => $this->t('Disable sharing if your 404 page includes the requested URL or if its content or headers vary by path. Otherwise, visitors may see details from another missing URL.'),
      '#default_value' => $config->get('share_404') ?? TRUE,
    ];

    $form['collapse_query_strings'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Group query strings on selected paths'),
      '#description' => $this->t('Only group pages with equivalent responses. Excluded paths keep the full query string.'),
      '#default_value' => $config->get('collapse_query_strings') ?? FALSE,
    ];

    $form['path_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Path list'),
      '#open' => TRUE,
      '#states' => [
        'visible' => [
          ':input[name="collapse_query_strings"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['path_settings']['path_list_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Path list mode'),
      '#options' => [
        'whitelist' => $this->t('Whitelist – apply query grouping <em>only</em> to the listed paths'),
        'blacklist' => $this->t('Blacklist – apply query grouping everywhere <em>except</em> the listed paths'),
      ],
      '#default_value' => $config->get('path_list_mode') ?? 'whitelist',
    ];

    $pathList = $config->get('path_list') ?? [];
    $form['path_settings']['path_list'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Paths'),
      '#description' => $this->t('Enter one absolute path per line (e.g. <code>/about</code>). Only exact paths are matched; query strings and fragments must be omitted.'),
      '#default_value' => implode("\n", $pathList),
      '#rows' => 8,
    ];

    $form['query_param_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Query parameter list'),
      '#open' => TRUE,
      '#states' => [
        'visible' => [
          ':input[name="collapse_query_strings"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['query_param_settings']['query_param_list_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Query parameter list mode'),
      '#options' => [
        'blacklist' => $this->t('Blacklist – ignore listed parameters (keep all others distinct)'),
        'whitelist' => $this->t('Whitelist – keep only listed parameters distinct (ignore all others)'),
      ],
      '#default_value' => $config->get('query_param_list_mode') ?? 'blacklist',
    ];

    $queryParamList = $config->get('query_param_list') ?? [];
    $form['query_param_settings']['query_param_list'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Query parameters'),
      '#description' => $this->t('Enter one top-level name per line. Use <code>filters</code> for <code>filters[color]</code> and <code>page_size</code> for <code>page.size</code>. Leave empty to ignore all query parameters on selected paths.'),
      '#default_value' => implode("\n", $queryParamList),
      '#rows' => 6,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    // Paths are matched exactly against the request path, which never contains
    // a query string, fragment or whitespace; such entries could never match.
    $invalidPaths = array_filter(
      $this->parseLines($form_state->getValue('path_list')),
      static fn(string $path): bool => !str_starts_with($path, '/') || preg_match('/[?#\s]/', $path) === 1,
    );
    if ($invalidPaths !== []) {
      $form_state->setErrorByName('path_list', $this->t('Each path must start with a forward slash and must not contain a query string, fragment or spaces. Invalid: %paths', [
        '%paths' => implode(', ', $invalidPaths),
      ]));
    }

    $invalidParams = array_filter(
      $this->parseLines($form_state->getValue('query_param_list')),
      static fn(string $param): bool => !SettingsParser::isParameterName($param),
    );
    if ($invalidParams !== []) {
      $form_state->setErrorByName('query_param_list', $this->t('Invalid query parameter names: %params', [
        '%params' => implode(', ', $invalidParams),
      ]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('page_cache_single.settings')
      ->set('share_404', (bool) $form_state->getValue('share_404'))
      ->set('collapse_query_strings', (bool) $form_state->getValue('collapse_query_strings'))
      ->set('path_list_mode', $form_state->getValue('path_list_mode'))
      ->set('path_list', $this->parseLines($form_state->getValue('path_list')))
      ->set('query_param_list_mode', $form_state->getValue('query_param_list_mode'))
      ->set('query_param_list', $this->parseLines($form_state->getValue('query_param_list')))
      ->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Parses a textarea value into a list of trimmed non-empty lines.
   *
   * @param string $raw
   *   Raw textarea content.
   *
   * @return list<string>
   *   Parsed lines.
   */
  private function parseLines(string $raw): array {
    return SettingsParser::parseLines($raw);
  }

}
