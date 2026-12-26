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

    $form['collapse_query_strings'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Ignore query strings globally'),
      '#description' => $this->t('When enabled, anonymous page cache entries are served regardless of query string parameters. Use the path list below to refine this behavior.'),
      '#default_value' => $config->get('collapse_query_strings') ?? TRUE,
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
        'blacklist' => $this->t('Blacklist – ignore query strings everywhere <em>except</em> the listed paths'),
        'whitelist' => $this->t('Whitelist – ignore query strings <em>only</em> for the listed paths'),
      ],
      '#default_value' => $config->get('path_list_mode') ?? 'blacklist',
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
        'blacklist' => $this->t('Blacklist – strip these parameters from cache keys (all others remain significant)'),
        'whitelist' => $this->t('Whitelist – only these parameters are significant (all others are stripped)'),
      ],
      '#default_value' => $config->get('query_param_list_mode') ?? 'blacklist',
    ];

    $queryParamList = $config->get('query_param_list') ?? [];
    $form['query_param_settings']['query_param_list'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Query parameters'),
      '#description' => $this->t('Enter one query parameter name per line (e.g. <code>utm_source</code>). Leave empty to apply no parameter-level filtering.'),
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

    $raw = $form_state->getValue('path_list');
    foreach ($this->parseLines($raw) as $path) {
      if (!str_starts_with($path, '/')) {
        $form_state->setErrorByName('path_settings][path_list', $this->t('Each path must start with a forward slash. Found: %path', ['%path' => $path]));
        return;
      }
    }

    $rawParams = $form_state->getValue('query_param_list');
    foreach ($this->parseLines($rawParams) as $param) {
      if (!preg_match('/^[a-zA-Z0-9_\-\[\]\.]+$/', $param)) {
        $form_state->setErrorByName('query_param_settings][query_param_list', $this->t('Invalid query parameter name: %param', ['%param' => $param]));
        return;
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('page_cache_single.settings')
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
