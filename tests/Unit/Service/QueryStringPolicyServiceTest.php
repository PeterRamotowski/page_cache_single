<?php

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\page_cache_single\Service\QueryStringPolicyService;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Unit tests for QueryStringPolicyService.
 *
 * @group page_cache_single
 * @coversDefaultClass \Drupal\page_cache_single\Service\QueryStringPolicyService
 */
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
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->willReturnCallback(
      static fn(string $key) => $settings[$key] ?? NULL
    );

    $factory = $this->createMock(ConfigFactoryInterface::class);
    $factory->method('get')->with('page_cache_single.settings')->willReturn($config);

    return $factory;
  }

  /**
   * @covers ::canCollapseQueryString
   */
  public function testCanCollapseReturnsFalseWithNoQueryString(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
    ]));
    $request = Request::create('https://example.com/foo');

    $this->assertFalse($service->canCollapseQueryString($request));
  }

  /**
   * @covers ::canCollapseQueryString
   */
  public function testCanCollapseReturnsFalseWhenDisabled(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => FALSE,
    ]));
    $request = Request::create('https://example.com/foo?bar=1');

    $this->assertFalse($service->canCollapseQueryString($request));
  }

  /**
   * @covers ::canCollapseQueryString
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
   * @covers ::canCollapseQueryString
   */
  public function testCanCollapseReturnsFalseForBlacklistedPath(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'path_list_mode' => 'blacklist',
      'path_list' => ['/excluded'],
      'query_param_list' => ['foo'],
      'query_param_list_mode' => 'ignorelist',
    ]));
    $request = Request::create('https://example.com/excluded?foo=bar');

    $this->assertFalse($service->canCollapseQueryString($request));
  }

  /**
   * @covers ::canCollapseQueryString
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
   * @covers ::canCollapseQueryString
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
   * @covers ::shouldStripQueryParams
   */
  public function testShouldStripReturnsFalseWithNoQueryString(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'query_param_list' => ['utm_source'],
    ]));
    $request = Request::create('https://example.com/foo');

    $this->assertFalse($service->shouldStripQueryParams($request));
  }

  /**
   * @covers ::shouldStripQueryParams
   */
  public function testShouldStripReturnsTrueWhenSomeParamsAreStripped(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'collapse_query_strings' => TRUE,
      'query_param_list' => ['utm_source'],
      'query_param_list_mode' => 'ignorelist',
    ]));
    // Request has two params; one is ignored, leaving one effective param.
    $request = Request::create('https://example.com/foo?page=2&utm_source=email');

    $this->assertTrue($service->shouldStripQueryParams($request));
  }

  /**
   * @covers ::getEffectiveQueryParams
   */
  public function testGetEffectiveQueryParamsInIgnorelistMode(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'query_param_list' => ['utm_source', 'utm_medium'],
      'query_param_list_mode' => 'ignorelist',
    ]));
    $request = Request::create('https://example.com/foo?page=2&utm_source=email&utm_medium=cpc');
    $params = $service->getEffectiveQueryParams($request);

    $this->assertArrayHasKey('page', $params);
    $this->assertArrayNotHasKey('utm_source', $params);
    $this->assertArrayNotHasKey('utm_medium', $params);
  }

  /**
   * @covers ::getEffectiveQueryParams
   */
  public function testGetEffectiveQueryParamsInKeeplistMode(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'query_param_list' => ['page'],
      'query_param_list_mode' => 'keeplist',
    ]));
    $request = Request::create('https://example.com/foo?page=2&utm_source=email');
    $params = $service->getEffectiveQueryParams($request);

    $this->assertArrayHasKey('page', $params);
    $this->assertArrayNotHasKey('utm_source', $params);
  }

  /**
   * @covers ::getEffectiveQueryParams
   */
  public function testGetEffectiveQueryParamsReturnsAllWhenListIsEmpty(): void {
    $service = new QueryStringPolicyService($this->mockConfigFactory([
      'query_param_list' => [],
    ]));
    $request = Request::create('https://example.com/foo?page=2&utm_source=email');
    $params = $service->getEffectiveQueryParams($request);

    $this->assertCount(2, $params);
  }

}
