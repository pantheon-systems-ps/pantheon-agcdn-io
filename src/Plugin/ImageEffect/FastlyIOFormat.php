<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Controls output format and quality via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_format',
  label: new TranslatableMarkup('Fastly IO: Format & Quality'),
  description: new TranslatableMarkup('Convert image format, set quality level, and enable auto-optimization via Fastly IO.'),
)]
class FastlyIOFormat extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'format' => '',
      'quality' => NULL,
      'optimize' => FALSE,
      'auto_format' => FALSE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['auto_format'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto format (recommended)'),
      '#description' => $this->t('Automatically selects the best format (JPEGXL > AVIF > WebP > JPEG) based on browser support. Overrides the format selection below.'),
      '#default_value' => $this->configuration['auto_format'],
    ];

    $form['format'] = [
      '#type' => 'select',
      '#title' => $this->t('Output format'),
      '#description' => $this->t('Force a specific output format. Ignored if auto format is enabled.'),
      '#default_value' => $this->configuration['format'],
      '#empty_option' => $this->t('- Original format -'),
      '#options' => [
        'JPEG' => [
          'jpeg' => 'JPEG',
          'pjpeg' => 'Progressive JPEG',
          'bjpeg' => 'Baseline JPEG',
        ],
        'Modern' => [
          'webp' => 'WebP',
          'webpll' => 'WebP Lossless',
          'webply' => 'WebP Lossy',
          'avif' => 'AVIF (Professional)',
          'jxl' => 'JPEG XL (Professional)',
          'pjxl' => 'Progressive JPEG XL (Professional)',
        ],
        'Other' => [
          'png' => 'PNG',
          'png8' => 'PNG8 (256 colors)',
          'gif' => 'GIF',
          'mp4' => 'MP4 (animated GIF sources only)',
        ],
      ],
      '#states' => [
        'disabled' => [
          ':input[name="data[auto_format]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['quality'] = [
      '#type' => 'number',
      '#title' => $this->t('Quality'),
      '#description' => $this->t('Compression quality (1-100). Applies to JPEG, WebP, AVIF, JPEGXL. Default is 85.'),
      '#default_value' => $this->configuration['quality'],
      '#min' => 1,
      '#max' => 100,
      '#field_suffix' => '%',
    ];

    $form['optimize'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto optimize'),
      '#description' => $this->t('Let Fastly automatically determine optimal quality compression.'),
      '#default_value' => $this->configuration['optimize'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['format'] = $form_state->getValue('format');
    $this->configuration['quality'] = $form_state->getValue('quality');
    $this->configuration['optimize'] = (bool) $form_state->getValue('optimize');
    $this->configuration['auto_format'] = (bool) $form_state->getValue('auto_format');
  }

  /**
   * {@inheritdoc}
   */
  public function applyEffect(ImageInterface $image) {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function transformDimensions(array &$dimensions, $uri) {
    // Format changes don't affect dimensions.
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $parts = [];
    if ($this->configuration['auto_format']) {
      $parts[] = 'auto format';
    }
    elseif ($this->configuration['format']) {
      $parts[] = strtoupper($this->configuration['format']);
    }
    if ($this->configuration['quality']) {
      $parts[] = 'q:' . $this->configuration['quality'];
    }
    if ($this->configuration['optimize']) {
      $parts[] = 'optimized';
    }

    $summary = [
      '#markup' => implode(', ', $parts) ?: $this->t('No format changes'),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getDerivativeExtension($extension) {
    if ($this->configuration['auto_format']) {
      // Can't predict; keep original.
      return $extension;
    }
    $format = $this->configuration['format'];
    $map = [
      'jpeg' => 'jpg',
      'pjpeg' => 'jpg',
      'bjpeg' => 'jpg',
      'webp' => 'webp',
      'webpll' => 'webp',
      'webply' => 'webp',
      'avif' => 'avif',
      'jxl' => 'jxl',
      'pjxl' => 'jxl',
      'png' => 'png',
      'png8' => 'png',
      'gif' => 'gif',
      'mp4' => 'mp4',
    ];
    return $map[$format] ?? $extension;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    $params = [];

    if ($this->configuration['auto_format']) {
      $params['auto'] = 'webp';
    }
    elseif (!empty($this->configuration['format'])) {
      $params['format'] = $this->configuration['format'];
    }

    if (!empty($this->configuration['quality'])) {
      $params['quality'] = (int) $this->configuration['quality'];
    }

    if ($this->configuration['optimize']) {
      $params['optimize'] = 'medium';
    }

    return $params;
  }

}
