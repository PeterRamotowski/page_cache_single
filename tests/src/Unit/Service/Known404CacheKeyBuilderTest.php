<?php

declare(strict_types=1);

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\page_cache_single\Service\Known404CacheKeyBuilder;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;

/**
 * Unit tests for Known404CacheKeyBuilder.
 */
#[Group('page_cache_single')]
#[CoversClass(Known404CacheKeyBuilder::class)]
class Known404CacheKeyBuilderTest extends UnitTestCase {

  /**
   * The service under test.
   *
   * @var \Drupal\page_cache_single\Service\Known404CacheKeyBuilder
   */
  private Known404CacheKeyBuilder $builder;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->builder = new Known404CacheKeyBuilder();
  }

  /**
   * Tests build returns prefixed key.
   */
  public function testBuildReturnsPrefixedKey(): void {
    $request = Request::create('https://example.com/no-such-page');
    $key = $this->builder->build($request);

    $this->assertStringStartsWith(Known404CacheKeyBuilder::PREFIX, $key);
  }

  /**
   * Tests build is deterministic.
   */
  public function testBuildIsDeterministic(): void {
    $request = Request::create('https://example.com/foo');
    $this->assertSame($this->builder->build($request), $this->builder->build($request));
  }

  /**
   * Tests build differs for different paths.
   */
  public function testBuildDiffersForDifferentPaths(): void {
    $request1 = Request::create('https://example.com/foo');
    $request2 = Request::create('https://example.com/bar');

    $this->assertNotSame($this->builder->build($request1), $this->builder->build($request2));
  }

  /**
   * Tests build differs for different formats.
   */
  public function testBuildDiffersForDifferentFormats(): void {
    $request = Request::create('https://example.com/foo');
    $keyHtml = $this->builder->build($request, 'html');
    $keyJson = $this->builder->build($request, 'json');

    $this->assertNotSame($keyHtml, $keyJson);
  }

  /**
   * Tests build differs for different hosts.
   */
  public function testBuildDiffersForDifferentHosts(): void {
    $request1 = Request::create('https://example.com/foo');
    $request2 = Request::create('https://other.com/foo');

    $this->assertNotSame($this->builder->build($request1), $this->builder->build($request2));
  }

}
