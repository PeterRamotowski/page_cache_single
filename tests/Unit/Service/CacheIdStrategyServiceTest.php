<?php

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\page_cache_single\Contract\Known404RepositoryInterface;
use Drupal\page_cache_single\Contract\LanguageDetectionInterface;
use Drupal\page_cache_single\Contract\QueryStringPolicyInterface;
use Drupal\page_cache_single\Service\CacheIdStrategyService;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unit tests for CacheIdStrategyService.
 *
 * @group page_cache_single
 * @coversDefaultClass \Drupal\page_cache_single\Service\CacheIdStrategyService
 */
class CacheIdStrategyServiceTest extends UnitTestCase {

  /**
   * Mock language detection service.
   *
   * @var \Drupal\page_cache_single\Contract\LanguageDetectionInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  private LanguageDetectionInterface $languageDetection;

  /**
   * Mock known 404 repository.
   *
   * @var \Drupal\page_cache_single\Contract\Known404RepositoryInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  private Known404RepositoryInterface $known404;

  /**
   * Mock query string policy service.
   *
   * @var \Drupal\page_cache_single\Contract\QueryStringPolicyInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  private QueryStringPolicyInterface $queryStringPolicy;

  /**
   * The service under test.
   *
   * @var \Drupal\page_cache_single\Service\CacheIdStrategyService
   */
  private CacheIdStrategyService $service;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->languageDetection = $this->createMock(LanguageDetectionInterface::class);
    $this->languageDetection->method('getLanguagePrefixFromPath')->willReturn('en');

    $this->known404 = $this->createMock(Known404RepositoryInterface::class);
    $this->queryStringPolicy = $this->createMock(QueryStringPolicyInterface::class);

    $this->service = new CacheIdStrategyService(
      $this->languageDetection,
      $this->known404,
      $this->queryStringPolicy,
    );
  }

  /**
   * @covers ::buildCoreCacheId
   */
  public function testBuildCoreCacheIdIncludesFullUri(): void {
    $request = Request::create('https://example.com/node/1?foo=bar');
    $cid = $this->service->buildCoreCacheId($request, 'html');

    $this->assertStringContainsString('https://example.com/node/1?foo=bar', $cid);
    $this->assertStringContainsString('html', $cid);
  }

  /**
   * @covers ::buildShared404CacheId
   */
  public function testBuildShared404CacheIdContains404Marker(): void {
    $request = Request::create('https://example.com/no-such-page');
    $cid = $this->service->buildShared404CacheId($request);

    $this->assertStringContainsString('404', $cid);
    $this->assertStringContainsString('example.com', $cid);
  }

  /**
   * @covers ::isShared404CacheId
   */
  public function testIsShared404CacheIdReturnsTrueForMatchingId(): void {
    $request = Request::create('https://example.com/no-such-page');
    $shared = $this->service->buildShared404CacheId($request);

    $this->assertTrue($this->service->isShared404CacheId($request, NULL, $shared));
  }

  /**
   * @covers ::isShared404CacheId
   */
  public function testIsShared404CacheIdReturnsFalseForDifferentId(): void {
    $request = Request::create('https://example.com/no-such-page');

    $this->assertFalse($this->service->isShared404CacheId($request, NULL, 'some:other:cid'));
  }

  /**
   * @covers ::shouldUseShared404Storage
   */
  public function testShouldUseShared404StorageReturnsTrueFor404WithoutQuery(): void {
    $request = Request::create('https://example.com/missing');
    $response = new Response('Not found', 404);

    $this->assertTrue($this->service->shouldUseShared404Storage($request, $response));
  }

  /**
   * @covers ::shouldUseShared404Storage
   */
  public function testShouldUseShared404StorageReturnsFalseFor200(): void {
    $request = Request::create('https://example.com/exists');
    $response = new Response('OK', 200);

    $this->assertFalse($this->service->shouldUseShared404Storage($request, $response));
  }

  /**
   * @covers ::shouldUseShared404Storage
   */
  public function testShouldUseShared404StorageReturnsFalseWhenQueryPresent(): void {
    $request = Request::create('https://example.com/missing?foo=bar');
    $response = new Response('Not found', 404);

    $this->assertFalse($this->service->shouldUseShared404Storage($request, $response));
  }

  /**
   * @covers ::getCacheId
   */
  public function testGetCacheIdUsesShared404WhenKnownMissing(): void {
    $request = Request::create('https://example.com/known-missing');
    $this->known404->method('isKnownMissing')->willReturn(TRUE);

    $cid = $this->service->getCacheId($request);
    $shared = $this->service->buildShared404CacheId($request);

    $this->assertSame($shared, $cid);
  }

  /**
   * @covers ::getCacheId
   */
  public function testGetCacheIdUsesCoreCacheIdForNormalRequest(): void {
    $request = Request::create('https://example.com/node/1');
    $this->known404->method('isKnownMissing')->willReturn(FALSE);
    $this->queryStringPolicy->method('canCollapseQueryString')->willReturn(FALSE);
    $this->queryStringPolicy->method('shouldStripQueryParams')->willReturn(FALSE);

    $cid = $this->service->getCacheId($request);
    $core = $this->service->buildCoreCacheId($request);

    $this->assertSame($core, $cid);
  }

}
