<?php

namespace Drupal\fastly_image_optimizer;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\image\ImageStyleInterface;

/**
 * Builds Fastly IO URLs from image style configurations.
 */
class FastlyIOUrlBuilder {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected ConfigFactoryInterface $configFactory,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
  ) {}

  /**
   * Checks if Fastly IO is enabled.
   */
  public function isEnabled(): bool {
    return (bool) $this->configFactory->get('fastly_image_optimizer.settings')->get('enabled');
  }

  /**
   * Builds a Fastly IO URL for an image with a given style.
   *
   * @param string $image_uri
   *   The original image URI (e.g., public://images/photo.jpg).
   * @param string $image_style_name
   *   The machine name of the image style.
   *
   * @return string|null
   *   The Fastly IO URL, or NULL if the style has no Fastly IO effects.
   */
  public function buildUrl(string $image_uri, string $image_style_name): ?string {
    if (!$this->isEnabled()) {
      return NULL;
    }

    $style = $this->entityTypeManager->getStorage('image_style')->load($image_style_name);
    if (!$style instanceof ImageStyleInterface) {
      return NULL;
    }

    return $this->buildUrlFromStyle($image_uri, $style);
  }

  /**
   * Builds a Fastly IO URL from an ImageStyle entity.
   */
  public function buildUrlFromStyle(string $image_uri, ImageStyleInterface $style): ?string {
    $params = $this->collectParameters($style);
    if (empty($params)) {
      return NULL;
    }

    $base_url = $this->getBaseImageUrl($image_uri);
    $query = http_build_query($params, '', '&');

    $separator = str_contains($base_url, '?') ? '&' : '?';
    return $base_url . $separator . $query;
  }

  /**
   * Collects all Fastly IO parameters from an image style's effects.
   *
   * @param \Drupal\image\ImageStyleInterface $style
   *   The image style entity.
   *
   * @return array
   *   Merged array of all IO parameters from all effects.
   */
  public function collectParameters(ImageStyleInterface $style): array {
    $params = [];

    foreach ($style->getEffects() as $effect) {
      if ($effect instanceof FastlyIOEffectInterface) {
        $params = array_merge($params, $effect->getIOParameters());
      }
    }

    return $params;
  }

  /**
   * Resolves an image URI to its public URL.
   */
  protected function getBaseImageUrl(string $image_uri): string {
    $config = $this->configFactory->get('fastly_image_optimizer.settings');
    $base_url = $config->get('base_url');

    $url = $this->fileUrlGenerator->generateAbsoluteString($image_uri);

    if (!empty($base_url)) {
      $parsed = parse_url($url);
      $path = $parsed['path'] ?? '';
      $url = rtrim($base_url, '/') . $path;
    }

    return $url;
  }

}
