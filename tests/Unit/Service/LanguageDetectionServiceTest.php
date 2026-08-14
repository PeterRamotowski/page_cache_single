<?php

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\Core\Config\StorageInterface;
use Drupal\Core\Language\LanguageDefault;
use Drupal\page_cache_single\Service\LanguageDetectionService;
use Drupal\Tests\UnitTestCase;
use Psr\Log\NullLogger;

/**
 * Unit tests for LanguageDetectionService.
 *
 * @group page_cache_single
 * @coversDefaultClass \Drupal\page_cache_single\Service\LanguageDetectionService
 */
class LanguageDetectionServiceTest extends UnitTestCase {

  /**
   * Builds a LanguageDetectionService with stub config data.
   *
   * @param array<string, mixed> $systemSite
   *   Values for the system.site config object.
   * @param array<string, mixed> $languageNegotiation
   *   Values for the language.negotiation config object.
   * @param \Drupal\Core\Language\LanguageDefault|null $languageDefault
   *   Optional language default service.
   *
   * @return \Drupal\page_cache_single\Service\LanguageDetectionService
   *   The service instance.
   */
  private function buildService(
    array $systemSite = [],
    array $languageNegotiation = [],
    ?LanguageDefault $languageDefault = NULL,
  ): LanguageDetectionService {
    $storage = $this->createMock(StorageInterface::class);
    $storage->method('read')->willReturnMap([
      ['system.site', $systemSite],
      ['language.negotiation', $languageNegotiation],
    ]);

    return new LanguageDetectionService($storage, $languageDefault, new NullLogger());
  }

  /**
   * @covers ::getDefaultLanguageCode
   */
  public function testGetDefaultLanguageCodeFromLanguageDefault(): void {
    $languageDefault = new LanguageDefault(['id' => 'pl']);
    $service = $this->buildService([], [], $languageDefault);

    $this->assertSame('pl', $service->getDefaultLanguageCode());
  }

  /**
   * @covers ::getDefaultLanguageCode
   */
  public function testGetDefaultLanguageCodeFallsBackToConfigStorage(): void {
    $service = $this->buildService(['langcode' => 'de'], []);

    $this->assertSame('de', $service->getDefaultLanguageCode());
  }

  /**
   * @covers ::getDefaultLanguageCode
   */
  public function testGetDefaultLanguageCodeFallsBackToEnglish(): void {
    $service = $this->buildService([], []);

    $this->assertSame('en', $service->getDefaultLanguageCode());
  }

  /**
   * @covers ::getDefaultLanguageCode
   */
  public function testGetDefaultLanguageCodeIsCached(): void {
    $storage = $this->createMock(StorageInterface::class);
    $storage->expects($this->once())->method('read')->willReturn(['langcode' => 'fr']);

    $service = new LanguageDetectionService($storage, NULL, new NullLogger());

    // Two calls should only hit storage once.
    $service->getDefaultLanguageCode();
    $service->getDefaultLanguageCode();
  }

  /**
   * @covers ::getLanguagePrefixFromPath
   */
  public function testGetLanguagePrefixFromPathDetectsPrefix(): void {
    $service = $this->buildService(
      ['langcode' => 'en'],
      ['url' => ['prefixes' => ['pl' => 'pl', 'en' => '']]]
    );

    $this->assertSame('pl', $service->getLanguagePrefixFromPath('/pl/kontakt'));
  }

  /**
   * @covers ::getLanguagePrefixFromPath
   */
  public function testGetLanguagePrefixFromPathReturnsDefaultForRoot(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('en', $service->getLanguagePrefixFromPath('/'));
  }

  /**
   * @covers ::normalizePathByRemovingPrefix
   */
  public function testNormalizePathRemovesPrefix(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('/contact', $service->normalizePathByRemovingPrefix('/pl/contact', 'pl'));
  }

  /**
   * @covers ::normalizePathByRemovingPrefix
   */
  public function testNormalizePathReturnsPrefixOnlyAsRoot(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('/', $service->normalizePathByRemovingPrefix('/pl', 'pl'));
  }

  /**
   * @covers ::normalizePathByRemovingPrefix
   */
  public function testNormalizePathWithDefaultLanguageIsNoop(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('/contact', $service->normalizePathByRemovingPrefix('/contact', 'en'));
  }

}
