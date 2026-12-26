<?php

declare(strict_types=1);

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\page_cache_single\Service\Known404CacheKeyBuilder;
use Drupal\page_cache_single\Service\Known404Service;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Unit tests for Known404Service.
 */
#[Group('page_cache_single')]
#[CoversClass(Known404Service::class)]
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
   * Tests is known missing returns false when cache misses.
   */
  public function testIsKnownMissingReturnsFalseWhenCacheMisses(): void {
    $this->logger->expects($this->never())->method('warning');
    $this->cache->expects($this->once())->method('get')->willReturn(FALSE);
    $request = Request::create('https://example.com/missing');

    $this->assertFalse($this->service->isKnownMissing($request));
  }

  /**
   * Tests is known missing returns true when cache hits.
   */
  public function testIsKnownMissingReturnsTrueWhenCacheHits(): void {
    $this->logger->expects($this->never())->method('warning');
    $cacheObject = (object) ['data' => TRUE];
    $this->cache->expects($this->once())->method('get')->willReturn($cacheObject);
    $request = Request::create('https://example.com/missing');

    $this->assertTrue($this->service->isKnownMissing($request));
  }

  /**
   * Tests is known missing returns false on exception.
   */
  public function testIsKnownMissingReturnsFalseOnException(): void {
    $this->cache->expects($this->once())->method('get')->willThrowException(new \RuntimeException('DB error'));
    $this->logger->expects($this->once())->method('warning');
    $request = Request::create('https://example.com/missing');

    $this->assertFalse($this->service->isKnownMissing($request));
  }

  /**
   * Tests mark missing writes to cache.
   */
  public function testMarkMissingWritesToCache(): void {
    $this->logger->expects($this->never())->method('warning');
    $request = Request::create('https://example.com/missing');
    $expectedKey = $this->keyBuilder->build($request);
    $expire = 123456789;

    $this->cache->expects($this->once())
      ->method('set')
      ->with(
        $expectedKey,
        TRUE,
        $expire,
        $this->callback(static function (array $tags): bool {
          return in_array('4xx-response', $tags, TRUE)
            && in_array('routes', $tags, TRUE)
            && in_array('config:page_cache_single.settings', $tags, TRUE)
            && in_array('node:1', $tags, TRUE);
        })
      );

    $this->service->markMissing($request, NULL, $expire, ['node:1']);
  }

  /**
   * Tests mark missing logs warning on exception.
   */
  public function testMarkMissingLogsWarningOnException(): void {
    $this->cache->expects($this->once())->method('set')->willThrowException(new \RuntimeException('DB error'));
    $this->logger->expects($this->once())->method('warning');
    $request = Request::create('https://example.com/missing');

    // Should not throw.
    $this->service->markMissing($request, NULL, 123456789);
  }

  /**
   * Tests clear deletes from cache.
   */
  public function testClearDeletesFromCache(): void {
    $this->logger->expects($this->never())->method('warning');
    $request = Request::create('https://example.com/missing');
    $expectedKey = $this->keyBuilder->build($request);

    $this->cache->expects($this->once())->method('delete')->with($expectedKey);

    $this->service->clear($request);
  }

  /**
   * Tests clear logs warning on exception.
   */
  public function testClearLogsWarningOnException(): void {
    $this->cache->expects($this->once())->method('delete')->willThrowException(new \RuntimeException('DB error'));
    $this->logger->expects($this->once())->method('warning');
    $request = Request::create('https://example.com/missing');

    // Should not throw.
    $this->service->clear($request);
  }

}
