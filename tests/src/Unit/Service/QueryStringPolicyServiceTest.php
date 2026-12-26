<?php

declare(strict_types=1);

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\page_cache_single\Service\QueryStringPolicyService;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;

/**
 * Unit tests for QueryStringPolicyService.
 */
#[Group('page_cache_single')]
#[CoversClass(QueryStringPolicyService::class)]
class QueryStringPolicyServiceTest extends UnitTestCase {

  /**
   * Creates a mock config factory returning the given settings values.
   *
   * @param array<string, mixed> $settings
   *   Settings to expose via ->get().
   *
   * @return \Drupal\Core\Config\ConfigFactoryInterface
   *   The mock config factory.
   */
  private function mockConfigFactory(array $settings): ConfigFactoryInterface {
    $config = $this->createStub(ImmutableConfig::class);
    $config->method('get')->willReturnCallback(
      static fn(string $key) => $settings[$key] ?? NULL
    );

    $factory = $this->createMock(ConfigFactoryInterface::class);
    $factory->method('get')->with('page_cache_single.settings')->willReturn($config);

    return $factory;
  }

  /**
   * Tests can collapse returns false with no query string.
   */
  public function testCanCollapseReturnsFalseWithNoQueryString(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
    ]));
    $request = Request::create('https://example.com/foo');

    $this->assertFalse($service->canCollapseQueryString($request));
  }

  /**
   * Tests can collapse returns false when disabled.
   */
  public function testCanCollapseReturnsFalseWhenDisabled(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => FALSE,
    ]));
    $request = Request::create('https://example.com/foo?bar=1');

    $this->assertFalse($service->canCollapseQueryString($request));
  }

  /**
   * Tests can collapse returns true in blacklist mode.
   */
  public function testCanCollapseReturnsTrueInBlacklistMode(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'blacklist',
      'path_list' => ['/excluded'],
      'query_param_list' => [],
    ]));
    $request = Request::create('https://example.com/foo?utm_source=email');

    $this->assertTrue($service->canCollapseQueryString($request));
  }

  /**
   * Tests can collapse returns false for blacklisted path.
   */
  public function testCanCollapseReturnsFalseForBlacklistedPath(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'blacklist',
      'path_list' => ['/excluded'],
      'query_param_list' => ['foo'],
      'query_param_list_mode' => 'blacklist',
    ]));
    $request = Request::create('https://example.com/excluded?foo=bar');

    $this->assertFalse($service->canCollapseQueryString($request));
  }

  /**
   * Tests can collapse returns true for whitelisted path.
   */
  public function testCanCollapseReturnsTrueForWhitelistedPath(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'whitelist',
      'path_list' => ['/allowed'],
      'query_param_list' => [],
    ]));
    $request = Request::create('https://example.com/allowed?utm_source=email');

    $this->assertTrue($service->canCollapseQueryString($request));
  }

  /**
   * Tests can collapse returns false for non whitelisted path.
   */
  public function testCanCollapseReturnsFalseForNonWhitelistedPath(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'whitelist',
      'path_list' => ['/allowed'],
      'query_param_list' => [],
    ]));
    $request = Request::create('https://example.com/other?foo=bar');

    $this->assertFalse($service->canCollapseQueryString($request));
  }

  /**
   * Tests should strip returns false with no query string.
   */
  public function testShouldStripReturnsFalseWithNoQueryString(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'whitelist',
      'path_list' => ['/foo'],
      'query_param_list' => ['utm_source'],
    ]));
    $request = Request::create('https://example.com/foo');

    $this->assertFalse($service->shouldStripQueryParams($request));
  }

  /**
   * Tests should strip returns true when some params are stripped.
   */
  public function testShouldStripReturnsTrueWhenSomeParamsAreStripped(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'whitelist',
      'path_list' => ['/foo'],
      'query_param_list' => ['utm_source'],
      'query_param_list_mode' => 'blacklist',
    ]));
    // Request has two params; one is ignored, leaving one effective param.
    $request = Request::create('https://example.com/foo?page=2&utm_source=email');

    $this->assertTrue($service->shouldStripQueryParams($request));
    $excluded = Request::create('https://example.com/search?page=2&utm_source=email');
    $this->assertFalse($service->shouldStripQueryParams($excluded));
    $this->assertFalse($service->canCollapseQueryString($excluded));
    $this->assertTrue($service->canCollapseQueryString(Request::create('/foo?utm_source=email')));
  }

  /**
   * Tests get effective query params in blacklist mode.
   */
  public function testGetEffectiveQueryParamsInBlacklistMode(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'query_param_list' => ['utm_source', 'utm_medium'],
      'query_param_list_mode' => 'blacklist',
    ]));
    $request = Request::create('https://example.com/foo?page=2&utm_source=email&utm_medium=cpc');
    $params = $service->getEffectiveQueryParams($request);

    $this->assertArrayHasKey('page', $params);
    $this->assertArrayNotHasKey('utm_source', $params);
    $this->assertArrayNotHasKey('utm_medium', $params);
  }

  /**
   * Tests get effective query params in whitelist mode.
   */
  public function testGetEffectiveQueryParamsInWhitelistMode(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'query_param_list' => ['page'],
      'query_param_list_mode' => 'whitelist',
    ]));
    $request = Request::create('https://example.com/foo?page=2&utm_source=email');
    $params = $service->getEffectiveQueryParams($request);

    $this->assertArrayHasKey('page', $params);
    $this->assertArrayNotHasKey('utm_source', $params);
  }

  /**
   * Tests get effective query params returns none when list is empty.
   */
  public function testGetEffectiveQueryParamsReturnsNoneWhenListIsEmpty(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'query_param_list' => [],
    ]));
    $request = Request::create('https://example.com/foo?page=2&utm_source=email');
    $params = $service->getEffectiveQueryParams($request);

    $this->assertCount(0, $params);
  }

  /**
   * Tests invalid parameter names disable grouping and preserve full query.
   */
  public function testInvalidParameterNamesKeepFullQuerySignificant(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'whitelist',
      'path_list' => ['/about'],
      'query_param_list_mode' => 'blacklist',
      'query_param_list' => ['utm_source', 'filters[color]'],
    ]));
    $request = Request::create('https://example.com/about?utm_source=mail&page=2');

    $this->assertFalse($service->applies($request));
    $this->assertSame(['utm_source' => 'mail', 'page' => '2'], $service->getEffectiveQueryParams($request));
  }

  /**
   * Tests applies rejects invalid path or query parameter list modes.
   */
  public function testAppliesRejectsInvalidModes(): void {
    $request = Request::create('https://example.com/about?utm_source=mail');

    $invalidPathMode = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'invalid',
      'path_list' => ['/about'],
      'query_param_list_mode' => 'blacklist',
      'query_param_list' => [],
    ]));
    $this->assertFalse($invalidPathMode->applies($request));

    $invalidParamMode = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'whitelist',
      'path_list' => ['/about'],
      'query_param_list_mode' => 'invalid',
      'query_param_list' => ['utm_source'],
    ]));
    $this->assertFalse($invalidParamMode->applies($request));
  }

}
