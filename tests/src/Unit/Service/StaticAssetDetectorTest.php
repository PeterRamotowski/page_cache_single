<?php

declare(strict_types=1);

namespace Drupal\Tests\page_cache_single\Unit\Service;

use Drupal\page_cache_single\Service\StaticAssetDetector;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Unit tests for StaticAssetDetector.
 */
#[Group('page_cache_single')]
#[CoversClass(StaticAssetDetector::class)]
class StaticAssetDetectorTest extends UnitTestCase {

  /**
   * The service under test.
   *
   * @var \Drupal\page_cache_single\Service\StaticAssetDetector
   */
  private StaticAssetDetector $detector;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->detector = new StaticAssetDetector();
  }

  /**
   * Tests static directories are detected.
   */
  #[DataProvider('staticDirectoryProvider')]
  public function testStaticDirectoriesAreDetected(string $path): void {
    $this->assertTrue($this->detector->isStaticAsset($path));
  }

  /**
   * Data provider for static directory paths.
   *
   * @return array<string, array{string}>
   *   Test cases.
   */
  public static function staticDirectoryProvider(): array {
    return [
      'sites dir' => ['/sites/default/files/image.png'],
      'core dir' => ['/core/misc/drupal.js'],
      'themes dir' => ['/themes/custom/example_theme/logo.svg'],
      'modules dir' => ['/modules/contrib/views/css/views.css'],
      'libraries dir' => ['/libraries/jquery/jquery.min.js'],
    ];
  }

  /**
   * Tests static extensions are detected.
   */
  #[DataProvider('staticExtensionProvider')]
  public function testStaticExtensionsAreDetected(string $path): void {
    $this->assertTrue($this->detector->isStaticAsset($path));
  }

  /**
   * Data provider for paths with static file extensions.
   *
   * @return array<string, array{string}>
   *   Test cases.
   */
  public static function staticExtensionProvider(): array {
    return [
      'css' => ['/path/to/style.css'],
      'js' => ['/path/to/script.js'],
      'png' => ['/images/photo.png'],
      'jpg' => ['/images/photo.jpg'],
      'svg' => ['/images/icon.svg'],
      'woff2' => ['/fonts/font.woff2'],
      'pdf' => ['/docs/file.pdf'],
      'mp4' => ['/video/clip.mp4'],
      'json' => ['/api/data.json'],
      'map' => ['/js/app.js.map'],
    ];
  }

  /**
   * Tests dynamic paths are not detected.
   */
  #[DataProvider('dynamicPathProvider')]
  public function testDynamicPathsAreNotDetected(string $path): void {
    $this->assertFalse($this->detector->isStaticAsset($path));
  }

  /**
   * Data provider for dynamic Drupal page paths.
   *
   * @return array<string, array{string}>
   *   Test cases.
   */
  public static function dynamicPathProvider(): array {
    return [
      'homepage' => ['/'],
      'node' => ['/node/1'],
      'admin' => ['/admin/config'],
      'taxonomy' => ['/taxonomy/term/5'],
      'user' => ['/user/login'],
    ];
  }

  /**
   * Tests custom directories are respected.
   */
  public function testCustomDirectoriesAreRespected(): void {
    // Only '/custom/' is a static directory; default directories are not used.
    // The extension list is empty → defaults apply, so test with a non-static
    // extension to avoid a false positive from the extension check.
    $detector = new StaticAssetDetector(['/custom/'], []);
    $this->assertTrue($detector->isStaticAsset('/custom/file.sh'));
    $this->assertFalse($detector->isStaticAsset('/sites/default/script.sh'));
  }

  /**
   * Tests custom extensions are respected.
   */
  public function testCustomExtensionsAreRespected(): void {
    // Only 'php' is a static extension; default extensions are not used.
    // The directory list is empty → defaults apply, so use a path outside any
    // default directory to avoid a false positive from the directory check.
    $detector = new StaticAssetDetector([], ['php']);
    $this->assertTrue($detector->isStaticAsset('/path/to/file.php'));
    $this->assertFalse($detector->isStaticAsset('/path/to/script.js'));
  }

}
