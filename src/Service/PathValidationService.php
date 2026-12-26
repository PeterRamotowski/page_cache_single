<?php

declare(strict_types=1);

namespace Drupal\page_cache_single\Service;

use Drupal\Core\Routing\RouteProviderInterface;
use Drupal\page_cache_single\Contract\PathValidationInterface;
use Drupal\path_alias\AliasRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Validates paths against routes and aliases using Drupal's service layer.
 */
class PathValidationService implements PathValidationInterface {

  /**
   * Constructs a PathValidationService.
   *
   * @param \Drupal\Core\Routing\RouteProviderInterface $routeProvider
   *   The route provider service.
   * @param \Drupal\path_alias\AliasRepositoryInterface $aliasRepository
   *   The path alias repository service.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger channel.
   */
  public function __construct(
    protected RouteProviderInterface $routeProvider,
    protected AliasRepositoryInterface $aliasRepository,
    protected LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function isValidRoute(string $path): bool {
    try {
      $routes = $this->routeProvider->getRoutesByPattern($path);
      return $routes->count() > 0;
    }
    catch (\Throwable $e) {
      $this->logger->warning('Route validation failed for @path: @message', [
        '@path' => $path,
        '@message' => $e->getMessage(),
      ]);
      // Fail open — do not incorrectly cache a real page as 404.
      return TRUE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function isValidPathAlias(string $path, string $langcode = 'und'): bool {
    try {
      $alias = $this->aliasRepository->lookupByAlias($path, $langcode);
      if ($alias !== NULL) {
        return TRUE;
      }
      // Try without trailing slash.
      $alias = $this->aliasRepository->lookupByAlias(rtrim($path, '/'), $langcode);
      return $alias !== NULL;
    }
    catch (\Throwable $e) {
      $this->logger->warning('Alias validation failed for @path: @message', [
        '@path' => $path,
        '@message' => $e->getMessage(),
      ]);
      // Fail open — do not incorrectly cache a real page as 404.
      return TRUE;
    }
  }

}
