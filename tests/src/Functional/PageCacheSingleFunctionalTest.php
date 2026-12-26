<?php

declare(strict_types=1);

namespace Drupal\Tests\page_cache_single\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\system\Functional\Cache\AssertPageCacheContextsAndTagsTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Functional tests for the PageCacheSingle module.
 *
 * This test ensures that 404 pages and non-404 pages are cached correctly
 * according to the custom caching logic implemented in the module.
 */
#[Group('page_cache_single')]
#[RunTestsInSeparateProcesses]
class PageCacheSingleFunctionalTest extends BrowserTestBase {

  use AssertPageCacheContextsAndTagsTrait;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->createContentType(['type' => 'page']);
  }

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'page_cache',
    'page_cache_single',
    'page_cache_single_test',
    'node',
    'path',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests caching behavior for non existing pages.
   */
  public function testCacheFor404Pages(): void {
    $this->enablePageCaching();

    $this->assertTrue($this->config('page_cache_single.settings')->get('share_404'));
    $path = '/non-existent-path';

    $this->drupalGet($path);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');
    $this->assertSession()->statusCodeEquals(404);

    $this->drupalGet($path);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');

    $cache = $this->container->get('database')->select('cache_page', 'c')
      ->fields('c', ['cid'])
      ->condition('cid', '%404%', 'LIKE')
      ->execute()
      ->fetchField();
    $this->assertNotEmpty($cache);

    $this->config('page_cache_single.settings')->set('share_404', FALSE)->save();
    $this->drupalGet($path);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');
    $this->drupalGet($path);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');

    $this->drupalGet($path, ['query' => ['foo' => 'bar']]);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');
    $this->assertSession()->statusCodeEquals(404);

    $this->drupalGet($path, ['query' => ['foo' => 'bar']]);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');
  }

  /**
   * Preserves 404 opt-outs and pauses legacy site-wide query grouping.
   */
  public function testUpgradeDefaults(): void {
    $this->container->get('module_handler')->loadInclude('page_cache_single', 'install');
    $config = $this->config('page_cache_single.settings');
    $config->clear('share_404')
      ->set('collapse_query_strings', TRUE)
      ->set('path_list_mode', 'blacklist')
      ->save();
    \page_cache_single_update_11001();
    $this->assertTrue($config->get('share_404'));
    $this->assertFalse($config->get('collapse_query_strings'));
    $config->set('share_404', FALSE)->save();
    \page_cache_single_update_11001();
    $this->assertFalse($config->get('share_404'));
  }

  /**
   * Tests caching behavior for existing pages.
   */
  public function testCacheForNon404Pages(): void {
    $this->enablePageCaching();

    $node = $this->drupalCreateNode([
      'title' => 'Test Page',
      'type' => 'page',
      'status' => 1,
    ]);
    $nodePath = 'node/' . $node->id();

    $this->drupalGet($nodePath);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');
    $this->assertSession()->statusCodeEquals(200);

    $this->drupalGet($nodePath);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');

    $cache = $this->container->get('database')->select('cache_page', 'c')
      ->fields('c', ['cid'])
      ->condition('cid', '%' . $nodePath . '%', 'LIKE')
      ->execute()
      ->fetchField();
    $this->assertNotEmpty($cache);

    $this->drupalGet($nodePath, ['query' => ['foo' => 'bar']]);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');

    $this->drupalGet($nodePath, ['query' => ['foo' => 'bar']]);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');
  }

  /**
   * Tests that query-sensitive page output is not collapsed.
   */
  public function testQuerySensitiveResponsesAreNotCollapsed(): void {
    $this->enablePageCaching();
    $this->assertFalse($this->config('page_cache_single.settings')->get('collapse_query_strings'));

    $path = '/page-cache-single-test/query';

    $this->drupalGet($path, ['query' => ['value' => 'alpha']]);
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('value: alpha');
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');

    $this->drupalGet($path, ['query' => ['value' => 'beta']]);
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('value: beta');
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');

    $this->drupalGet($path, ['query' => ['value' => 'alpha']]);
    $this->assertSession()->pageTextContains('value: alpha');
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');
  }

  /**
   * Groups campaign parameters while preserving significant values.
   */
  public function testParameterPolicy(): void {
    $this->enablePageCaching();
    $path = '/page-cache-single-test/query';
    $this->config('page_cache_single.settings')
      ->set('collapse_query_strings', TRUE)
      ->set('path_list', [$path])
      ->set('query_param_list', ['utm_source'])
      ->save();
    foreach (['alpha', 'beta'] as $value) {
      foreach (['email' => 'MISS', 'social' => 'HIT'] as $source => $result) {
        $this->drupalGet($path, ['query' => ['value' => $value, 'utm_source' => $source]]);
        $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', $result);
        $this->assertSession()->pageTextContains('value: ' . $value);
      }
    }
    $this->config('page_cache_single.settings')->set('path_list', [])->save();
    $this->drupalGet($path, ['query' => ['value' => 'alpha', 'utm_source' => 'email']]);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'MISS');
  }

  /**
   * Tests that the settings form rejects paths that can never match.
   */
  public function testSettingsFormRejectsUnmatchablePaths(): void {
    $this->drupalLogin($this->drupalCreateUser(['administer site configuration']));
    $this->drupalGet('/admin/config/development/page-cache-single');

    $this->assertSession()->checkboxChecked('share_404');
    $this->assertSession()->checkboxNotChecked('collapse_query_strings');
    $this->submitForm([
      'path_list' => "about\n/contact?x=1\n/faq#top\n/valid",
    ], 'Save configuration');
    $this->assertSession()->pageTextContains('Invalid: about, /contact?x=1, /faq#top');
    $this->assertSame([], $this->config('page_cache_single.settings')->get('path_list'));

    $this->submitForm(['path_list' => "/valid\n/about"], 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');
    $this->assertSame(['/valid', '/about'], $this->config('page_cache_single.settings')->get('path_list'));
  }

}
