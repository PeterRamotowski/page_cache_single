<?php

declare(strict_types=1);

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\page_cache_single\Contract\Known404RepositoryInterface;
use Drupal\page_cache_single\Contract\LanguageDetectionInterface;
use Drupal\page_cache_single\Contract\QueryStringPolicyInterface;
use Drupal\page_cache_single\Service\CacheIdStrategyService;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\Stub;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unit tests for CacheIdStrategyService.
 */
#[Group('page_cache_single')]
#[CoversClass(CacheIdStrategyService::class)]
class CacheIdStrategyServiceTest extends UnitTestCase {

  /**
   * The language detection service stub.
   */
  private LanguageDetectionInterface&Stub $languageDetection;

  /**
   * The known 404 repository stub.
   */
  private Known404RepositoryInterface&Stub $known404;

  /**
   * The query string policy service stub.
   */
  private QueryStringPolicyInterface&Stub $queryStringPolicy;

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

    $this->languageDetection = $this->createStub(LanguageDetectionInterface::class);
    $this->languageDetection->method('getLanguageCodeFromPath')->willReturn('en');

    $this->known404 = $this->createStub(Known404RepositoryInterface::class);
    $this->queryStringPolicy = $this->createStub(QueryStringPolicyInterface::class);

    $this->service = new CacheIdStrategyService(
      $this->languageDetection,
      $this->known404,
      $this->queryStringPolicy,
      $this->getConfigFactoryStub(['page_cache_single.settings' => ['share_404' => TRUE]]),
    );
  }

  /**
   * Tests build core cache id includes full uri.
   */
  public function testBuildCoreCacheIdIncludesFullUri(): void {
    $request = Request::create('https://example.com/node/1?foo=bar');
    $cid = $this->service->buildCoreCacheId($request, 'html');

    $this->assertStringContainsString('https://example.com/node/1?foo=bar', $cid);
    $this->assertStringContainsString('html', $cid);
  }

  /**
   * Tests build shared404 cache id contains404 marker.
   */
  public function testBuildShared404CacheIdContains404Marker(): void {
    $request = Request::create('https://example.com/no-such-page');
    $cid = $this->service->buildShared404CacheId($request);

    $this->assertStringContainsString('404', $cid);
    $this->assertStringContainsString('example.com', $cid);
  }

  /**
   * Tests is shared404 cache id returns true for matching id.
   */
  public function testIsShared404CacheIdReturnsTrueForMatchingId(): void {
    $request = Request::create('https://example.com/no-such-page');
    $shared = $this->service->buildShared404CacheId($request);

    $this->assertTrue($this->service->isShared404CacheId($request, NULL, $shared));
  }

  /**
   * Tests is shared404 cache id returns false for different id.
   */
  public function testIsShared404CacheIdReturnsFalseForDifferentId(): void {
    $request = Request::create('https://example.com/no-such-page');

    $this->assertFalse($this->service->isShared404CacheId($request, NULL, 'some:other:cid'));
  }

  /**
   * Tests should use shared404 storage returns true for404 without query.
   */
  public function testShouldUseShared404StorageReturnsTrueFor404WithoutQuery(): void {
    $request = Request::create('https://example.com/missing');
    $response = new Response('Not found', 404);

    $this->assertTrue($this->service->shouldUseShared404Storage($request, $response));
  }

  /**
   * Tests should use shared404 storage returns false for200.
   */
  public function testShouldUseShared404StorageReturnsFalseFor200(): void {
    $request = Request::create('https://example.com/exists');
    $response = new Response('OK', 200);

    $this->assertFalse($this->service->shouldUseShared404Storage($request, $response));
  }

  /**
   * Tests should use shared404 storage returns false when query present.
   */
  public function testShouldUseShared404StorageReturnsFalseWhenQueryPresent(): void {
    $request = Request::create('https://example.com/missing?foo=bar');
    $response = new Response('Not found', 404);

    $this->assertFalse($this->service->shouldUseShared404Storage($request, $response));
  }

  /**
   * Tests get cache id uses shared404 when known missing.
   */
  public function testGetCacheIdUsesShared404WhenKnownMissing(): void {
    $request = Request::create('https://example.com/known-missing');
    $this->known404->method('isKnownMissing')->willReturn(TRUE);

    $cid = $this->service->getCacheId($request);
    $shared = $this->service->buildShared404CacheId($request);

    $this->assertSame($shared, $cid);
  }

  /**
   * Tests get cache id uses core cache id for normal request.
   */
  public function testGetCacheIdUsesCoreCacheIdForNormalRequest(): void {
    $request = Request::create('https://example.com/node/1');
    $this->known404->method('isKnownMissing')->willReturn(FALSE);
    $this->queryStringPolicy->method('applies')->willReturn(FALSE);

    $cid = $this->service->getCacheId($request);
    $core = $this->service->buildCoreCacheId($request);

    $this->assertSame($core, $cid);
  }

  /**
   * Tests shared 404 is disabled when share_404 config is false.
   */
  public function testShare404DisabledFallsBackToCoreCacheId(): void {
    $this->known404->method('isKnownMissing')->willReturn(TRUE);
    $this->queryStringPolicy->method('applies')->willReturn(FALSE);

    $service = new CacheIdStrategyService(
      $this->languageDetection,
      $this->known404,
      $this->queryStringPolicy,
      $this->getConfigFactoryStub(['page_cache_single.settings' => ['share_404' => FALSE]]),
    );

    $request = Request::create('https://example.com/known-missing');
    $response = new Response('Not found', 404);

    $this->assertFalse($service->shouldUseShared404Storage($request, $response));
    $this->assertSame($service->buildCoreCacheId($request, 'html'), $service->getCacheId($request, 'html'));
  }

  /**
   * Tests share_404 defaults to enabled when absent from config.
   */
  public function testShare404DefaultsToEnabledWhenUnset(): void {
    $this->known404->method('isKnownMissing')->willReturn(TRUE);

    $service = new CacheIdStrategyService(
      $this->languageDetection,
      $this->known404,
      $this->queryStringPolicy,
      $this->getConfigFactoryStub(['page_cache_single.settings' => []]),
    );

    $request = Request::create('https://example.com/known-missing');
    $response = new Response('Not found', 404);

    $this->assertTrue($service->shouldUseShared404Storage($request, $response));
    $this->assertSame($service->buildShared404CacheId($request, 'html'), $service->getCacheId($request, 'html'));
  }

  /**
   * Tests get cache id builds canonical stripped key when policy applies.
   */
  public function testGetCacheIdUsesStrippedQueryKeyWhenPolicyApplies(): void {
    $this->known404->method('isKnownMissing')->willReturn(FALSE);
    $this->queryStringPolicy->method('applies')->willReturn(TRUE);
    $this->queryStringPolicy->method('getEffectiveQueryParams')->willReturn([
      'z' => '2',
      'a' => '1',
    ]);

    $request = Request::create('https://example.com/about?z=2&utm_source=mail&a=1');
    $cid = $this->service->getCacheId($request, 'html');

    $this->assertSame('page_cache_single:https://example.com/about?a=1&z=2:html:en', $cid);
  }

  /**
   * Tests get cache id omits query string when all parameters are filtered.
   */
  public function testGetCacheIdOmitsQueryWhenNoEffectiveParamsRemain(): void {
    $this->known404->method('isKnownMissing')->willReturn(FALSE);
    $this->queryStringPolicy->method('applies')->willReturn(TRUE);
    $this->queryStringPolicy->method('getEffectiveQueryParams')->willReturn([]);

    $request = Request::create('https://example.com/about?utm_source=mail');
    $cid = $this->service->getCacheId($request, 'html');

    $this->assertSame('page_cache_single:https://example.com/about:html:en', $cid);
  }

}
