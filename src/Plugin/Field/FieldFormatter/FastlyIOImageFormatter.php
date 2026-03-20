<?php

namespace Drupal\fastly_image_optimizer\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\fastly_image_optimizer\FastlyIOUrlBuilder;
use Drupal\image\Plugin\Field\FieldFormatter\ImageFormatter;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Field formatter that renders images using Fastly IO URLs.
 *
 * Extends the standard image formatter to rewrite image style URLs
 * as Fastly IO URLs with query parameters.
 */
#[FieldFormatter(
  id: 'fastly_io_image',
  label: new TranslatableMarkup('Fastly IO Image'),
  description: new TranslatableMarkup('Display images using Fastly Image Optimizer CDN transformations.'),
  field_types: ['image'],
)]
class FastlyIOImageFormatter extends ImageFormatter {

  /**
   * The Fastly IO URL builder.
   */
  protected FastlyIOUrlBuilder $fastlyIOUrlBuilder;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->fastlyIOUrlBuilder = $container->get('fastly_image_optimizer.url_builder');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = parent::viewElements($items, $langcode);

    if (!$this->fastlyIOUrlBuilder->isEnabled()) {
      return $elements;
    }

    $image_style_setting = $this->getSetting('image_style');
    if (empty($image_style_setting)) {
      return $elements;
    }

    $files = $this->getEntitiesToView($items, $langcode);

    foreach ($elements as $delta => &$element) {
      if (!isset($files[$delta])) {
        continue;
      }

      $file = $files[$delta];
      $uri = $file->getFileUri();
      $io_url = $this->fastlyIOUrlBuilder->buildUrl($uri, $image_style_setting);

      if ($io_url) {
        // Replace the image URI with the Fastly IO URL.
        $element['#item_attributes']['src'] = $io_url;
        if (isset($element['#image_style'])) {
          // Set empty image_style to prevent Drupal from generating a derivative.
          $element['#theme'] = 'image';
          $element['#uri'] = $io_url;
        }
      }
    }

    return $elements;
  }

}
