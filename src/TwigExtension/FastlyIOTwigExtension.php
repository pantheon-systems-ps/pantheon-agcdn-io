<?php

namespace Drupal\fastly_image_optimizer\TwigExtension;

use Drupal\fastly_image_optimizer\FastlyIOUrlBuilder;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Twig extension providing Fastly IO URL generation.
 *
 * Usage in templates:
 *   {{ fastly_io_url('public://images/photo.jpg', 'thumbnail') }}
 */
class FastlyIOTwigExtension extends AbstractExtension {

  public function __construct(
    protected FastlyIOUrlBuilder $urlBuilder,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFunctions() {
    return [
      new TwigFunction('fastly_io_url', [$this, 'getUrl']),
    ];
  }

  /**
   * Generates a Fastly IO URL for an image with a given style.
   *
   * Falls back to the standard image style URL if Fastly IO is disabled
   * or no IO effects are configured.
   *
   * @param string $uri
   *   The image URI (e.g., public://images/photo.jpg).
   * @param string $image_style
   *   The image style machine name.
   *
   * @return string
   *   The Fastly IO URL or standard image style URL.
   */
  public function getUrl(string $uri, string $image_style): string {
    $io_url = $this->urlBuilder->buildUrl($uri, $image_style);
    if ($io_url) {
      return $io_url;
    }

    // Fallback to standard image style URL.
    $style = \Drupal::entityTypeManager()->getStorage('image_style')->load($image_style);
    if ($style) {
      return $style->buildUrl($uri);
    }

    return '';
  }

}
