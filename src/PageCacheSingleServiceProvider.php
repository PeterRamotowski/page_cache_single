<?php

declare(strict_types=1);

namespace Drupal\page_cache_single;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\page_cache_single\StackMiddleware\PageCacheSingle;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Service provider to override the default page cache middleware.
 */
class PageCacheSingleServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if (!$container->hasDefinition('http_middleware.page_cache')) {
      return;
    }

    $definition = $container->getDefinition('http_middleware.page_cache');
    if ($definition->getClass() !== 'Drupal\page_cache\StackMiddleware\PageCache') {
      return;
    }

    $definition->setClass(PageCacheSingle::class);
    $definition->addArgument(new Reference('page_cache_single.cache_id_strategy'));
    $definition->addArgument(new Reference('page_cache_single.known_404'));
  }

}
