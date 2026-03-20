<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Resizes an image using Fastly IO width, height, fit, and resize-filter.
 */
#[ImageEffect(
  id: 'fastly_io_resize',
  label: new TranslatableMarkup('Fastly IO: Resize'),
  description: new TranslatableMarkup('Resize images via Fastly IO with width, height, fit mode, and resize filter options.'),
)]
class FastlyIOResize extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'width' => NULL,
      'height' => NULL,
      'fit' => '',
      'resize_filter' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['width'] = [
      '#type' => 'number',
      '#title' => $this->t('Width'),
      '#description' => $this->t('Target width in pixels. Max 8192.'),
      '#default_value' => $this->configuration['width'],
      '#min' => 1,
      '#max' => 8192,
      '#field_suffix' => 'px',
    ];

    $form['height'] = [
      '#type' => 'number',
      '#title' => $this->t('Height'),
      '#description' => $this->t('Target height in pixels. Max 8192.'),
      '#default_value' => $this->configuration['height'],
      '#min' => 1,
      '#max' => 8192,
      '#field_suffix' => 'px',
    ];

    $form['fit'] = [
      '#type' => 'select',
      '#title' => $this->t('Fit mode'),
      '#description' => $this->t('How the image fits within the size bounds. Requires both width and height.'),
      '#default_value' => $this->configuration['fit'],
      '#empty_option' => $this->t('- None -'),
      '#options' => [
        'bounds' => $this->t('Bounds - fit entirely within dimensions'),
        'cover' => $this->t('Cover - fill entire region, may extend beyond'),
        'crop' => $this->t('Crop - resize and crop centrally to exact dimensions'),
      ],
    ];

    $form['resize_filter'] = [
      '#type' => 'select',
      '#title' => $this->t('Resize filter'),
      '#description' => $this->t('Interpolation method used when resizing.'),
      '#default_value' => $this->configuration['resize_filter'],
      '#empty_option' => $this->t('- Default -'),
      '#options' => [
        'lanczos3' => 'Lanczos3',
        'lanczos2' => 'Lanczos2',
        'bicubic' => 'Bicubic',
        'bilinear' => 'Bilinear',
        'nearest' => 'Nearest',
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['width'] = $form_state->getValue('width');
    $this->configuration['height'] = $form_state->getValue('height');
    $this->configuration['fit'] = $form_state->getValue('fit');
    $this->configuration['resize_filter'] = $form_state->getValue('resize_filter');
  }

  /**
   * {@inheritdoc}
   */
  public function applyEffect(ImageInterface $image) {
    // No local processing; Fastly IO handles this via URL parameters.
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function transformDimensions(array &$dimensions, $uri) {
    if ($this->configuration['width']) {
      $dimensions['width'] = $this->configuration['width'];
    }
    if ($this->configuration['height']) {
      $dimensions['height'] = $this->configuration['height'];
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $parts = [];
    if ($this->configuration['width']) {
      $parts[] = $this->configuration['width'] . 'w';
    }
    if ($this->configuration['height']) {
      $parts[] = $this->configuration['height'] . 'h';
    }
    if ($this->configuration['fit']) {
      $parts[] = 'fit:' . $this->configuration['fit'];
    }

    $summary = [
      '#markup' => implode(', ', $parts),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    $params = [];
    if (!empty($this->configuration['width'])) {
      $params['width'] = (int) $this->configuration['width'];
    }
    if (!empty($this->configuration['height'])) {
      $params['height'] = (int) $this->configuration['height'];
    }
    if (!empty($this->configuration['fit'])) {
      $params['fit'] = $this->configuration['fit'];
    }
    if (!empty($this->configuration['resize_filter'])) {
      $params['resize-filter'] = $this->configuration['resize_filter'];
    }
    return $params;
  }

}
