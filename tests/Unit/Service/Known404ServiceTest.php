<?php

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\page_cache_single\Service\Known404CacheKeyBuilder;
use Drupal\page_cache_single\Service\Known404Service;
use Drupal\Tests\UnitTestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Unit tests for Known404Service.
 *
 * @group page_cache_single
 * @coversDefaultClass \Drupal\page_cache_single\Service\Known404Service
 */
class Known404ServiceTest extends UnitTestCase {

  /**
   * Mock cache backend.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  private CacheBackendInterface $cache;

  /**
   * Mock logger.
   *
   * @var \Psr\Log\LoggerInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  private LoggerInterface $logger;

  /**
   * The cache key builder.
   *
   * @var \Drupal\page_cache_single\Service\Known404CacheKeyBuilder
   */
  private Known404CacheKeyBuilder $keyBuilder;

  /**
   * The service under test.
   *
   * @var \Drupal\page_cache_single\Service\Known404Service
   */
  private Known404Service $service;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->cache = $this->createMock(CacheBackendInterface::class);
    $this->logger = $this->createMock(LoggerInterface::class);
    $this->keyBuilder = new Known404CacheKeyBuilder();
    $this->service = new Known404Service($this->cache, $this->logger, $this->keyBuilder);
  }

  /**
   * @covers ::isKnownMissing
   */
  public function testIsKnownMissingReturnsFalseWhenCacheMisses(): void {
    $this->cache->method('get')->willReturn(FALSE);
    $request = Request::create('https://example.com/missing');

    $this->assertFalse($this->service->isKnownMissing($request));
  }

  /**
   * @covers ::isKnownMissing
   */
  public function testIsKnownMissingReturnsTrueWhenCacheHits(): void {
    $cacheObject = (object) ['data' => TRUE];
    $this->cache->method('get')->willReturn($cacheObject);
    $request = Request::create('https://example.com/missing');

    $this->assertTrue($this->service->isKnownMissing($request));
  }

  /**
   * @covers ::isKnownMissing
   */
  public function testIsKnownMissingReturnsFalseOnException(): void {
    $this->cache->method('get')->willThrowException(new \RuntimeException('DB error'));
    $this->logger->expects($this->once())->method('warning');
    $request = Request::create('https://example.com/missing');

    $this->assertFalse($this->service->isKnownMissing($request));
  }

  /**
   * @covers ::markMissing
   */
  public function testMarkMissingWritesToCache(): void {
    $request = Request::create('https://example.com/missing');
    $expectedKey = $this->keyBuilder->build($request);
    $expire = 123456789;

    $this->cache->expects($this->once())
      ->method('set')
      ->with(
        $expectedKey,
        TRUE,
        $expire,
        $this->containsEqual('4xx-response')
      );

    $this->service->markMissing($request, NULL, $expire);
  }

  /**
   * @covers ::markMissing
   */
  public function testMarkMissingLogsWarningOnException(): void {
    $this->cache->method('set')->willThrowException(new \RuntimeException('DB error'));
    $this->logger->expects($this->once())->method('warning');
    $request = Request::create('https://example.com/missing');

    // Should not throw.
    $this->service->markMissing($request, NULL, 123456789);
  }

  /**
   * @covers ::clear
   */
  public function testClearDeletesFromCache(): void {
    $request = Request::create('https://example.com/missing');
    $expectedKey = $this->keyBuilder->build($request);

    $this->cache->expects($this->once())->method('delete')->with($expectedKey);

    $this->service->clear($request);
  }

  /**
   * @covers ::clear
   */
  public function testClearLogsWarningOnException(): void {
    $this->cache->method('delete')->willThrowException(new \RuntimeException('DB error'));
    $this->logger->expects($this->once())->method('warning');
    $request = Request::create('https://example.com/missing');

    // Should not throw.
    $this->service->clear($request);
  }

}
