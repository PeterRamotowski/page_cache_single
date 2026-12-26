<?php

declare(strict_types=1);

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\Core\Config\StorageInterface;
use Drupal\Core\Language\LanguageDefault;
use Drupal\page_cache_single\Service\LanguageDetectionService;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\NullLogger;

/**
 * Unit tests for LanguageDetectionService.
 */
#[Group('page_cache_single')]
#[CoversClass(LanguageDetectionService::class)]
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
    $storage = $this->createStub(StorageInterface::class);
    $storage->method('read')->willReturnMap([
      ['system.site', $systemSite],
      ['language.negotiation', $languageNegotiation],
    ]);

    return new LanguageDetectionService($storage, $languageDefault, new NullLogger());
  }

  /**
   * Tests get default language code from language default.
   */
  public function testGetDefaultLanguageCodeFromLanguageDefault(): void {
    $languageDefault = new LanguageDefault(['id' => 'pl']);
    $service = $this->buildService([], [], $languageDefault);

    $this->assertSame('pl', $service->getDefaultLanguageCode());
  }

  /**
   * Tests get default language code falls back to config storage.
   */
  public function testGetDefaultLanguageCodeFallsBackToConfigStorage(): void {
    $service = $this->buildService(['langcode' => 'de'], []);

    $this->assertSame('de', $service->getDefaultLanguageCode());
  }

  /**
   * Tests get default language code falls back to english.
   */
  public function testGetDefaultLanguageCodeFallsBackToEnglish(): void {
    $service = $this->buildService([], []);

    $this->assertSame('en', $service->getDefaultLanguageCode());
  }

  /**
   * Tests get default language code is cached.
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
   * Tests get language prefix from path detects prefix.
   */
  public function testGetLanguagePrefixFromPathDetectsPrefix(): void {
    $service = $this->buildService(
      ['langcode' => 'en'],
      ['url' => ['prefixes' => ['pl' => 'pl', 'en' => '']]]
    );

    $this->assertSame('pl', $service->getLanguagePrefixFromPath('/pl/contact'));
  }

  /**
   * Tests get language prefix from path returns default for root.
   */
  public function testGetLanguagePrefixFromPathReturnsDefaultForRoot(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('en', $service->getLanguagePrefixFromPath('/'));
  }

  /**
   * Tests normalize path removes prefix.
   */
  public function testNormalizePathRemovesPrefix(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('/contact', $service->normalizePathByRemovingPrefix('/pl/contact', 'pl'));
  }

  /**
   * Tests normalize path returns prefix only as root.
   */
  public function testNormalizePathReturnsPrefixOnlyAsRoot(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('/', $service->normalizePathByRemovingPrefix('/pl', 'pl'));
  }

  /**
   * Tests normalize path with default language is noop.
   */
  public function testNormalizePathWithDefaultLanguageIsNoop(): void {
    $service = $this->buildService(['langcode' => 'en'], []);

    $this->assertSame('/contact', $service->normalizePathByRemovingPrefix('/contact', 'en'));
  }

}
