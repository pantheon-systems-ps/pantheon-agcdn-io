<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Crops an image using Fastly IO crop parameter.
 */
#[ImageEffect(
  id: 'fastly_io_crop',
  label: new TranslatableMarkup('Fastly IO: Crop'),
  description: new TranslatableMarkup('Crop images via Fastly IO with pixel dimensions, aspect ratios, smart crop, and face detection.'),
)]
class FastlyIOCrop extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'crop_width' => '',
      'crop_height' => '',
      'position_mode' => 'none',
      'x' => '',
      'y' => '',
      'offset_x' => '',
      'offset_y' => '',
      'smart' => FALSE,
      'safe' => FALSE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['crop_dimensions'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Crop dimensions'),
    ];

    $form['crop_dimensions']['crop_width'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Width'),
      '#description' => $this->t('Pixels (e.g., 640) or aspect ratio part (e.g., 16 for 16:9).'),
      '#default_value' => $this->configuration['crop_width'],
      '#size' => 10,
    ];

    $form['crop_dimensions']['crop_height'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Height'),
      '#description' => $this->t('Pixels (e.g., 480) or aspect ratio part (e.g., 9 for 16:9).'),
      '#default_value' => $this->configuration['crop_height'],
      '#size' => 10,
    ];

    $form['position_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Position mode'),
      '#default_value' => $this->configuration['position_mode'],
      '#options' => [
        'none' => $this->t('Center (default)'),
        'absolute' => $this->t('Absolute (x, y coordinates)'),
        'offset' => $this->t('Offset (percentage distribution)'),
      ],
    ];

    $form['absolute_position'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Absolute position'),
      '#states' => [
        'visible' => [
          ':input[name="data[position_mode]"]' => ['value' => 'absolute'],
        ],
      ],
    ];

    $form['absolute_position']['x'] = [
      '#type' => 'textfield',
      '#title' => $this->t('X position'),
      '#description' => $this->t('Pixels (e.g., 100) or percentage with p suffix (e.g., 25p).'),
      '#default_value' => $this->configuration['x'],
      '#size' => 10,
    ];

    $form['absolute_position']['y'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Y position'),
      '#description' => $this->t('Pixels (e.g., 100) or percentage with p suffix (e.g., 25p).'),
      '#default_value' => $this->configuration['y'],
      '#size' => 10,
    ];

    $form['offset_position'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Offset position'),
      '#states' => [
        'visible' => [
          ':input[name="data[position_mode]"]' => ['value' => 'offset'],
        ],
      ],
    ];

    $form['offset_position']['offset_x'] = [
      '#type' => 'number',
      '#title' => $this->t('Offset X (%)'),
      '#description' => $this->t('Percentage of remaining space on the left. 50 = centered.'),
      '#default_value' => $this->configuration['offset_x'],
      '#min' => 0,
      '#max' => 100,
    ];

    $form['offset_position']['offset_y'] = [
      '#type' => 'number',
      '#title' => $this->t('Offset Y (%)'),
      '#description' => $this->t('Percentage of remaining space on top. 50 = centered.'),
      '#default_value' => $this->configuration['offset_y'],
      '#min' => 0,
      '#max' => 100,
    ];

    $form['smart'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Smart crop'),
      '#description' => $this->t('Use content-aware cropping with face detection. Requires aspect ratio dimensions.'),
      '#default_value' => $this->configuration['smart'],
    ];

    $form['safe'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Safe mode'),
      '#description' => $this->t('Deliver intersection of original and specified region to prevent out-of-bounds errors.'),
      '#default_value' => $this->configuration['safe'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['crop_width'] = $form_state->getValue(['crop_dimensions', 'crop_width']);
    $this->configuration['crop_height'] = $form_state->getValue(['crop_dimensions', 'crop_height']);
    $this->configuration['position_mode'] = $form_state->getValue('position_mode');
    $this->configuration['x'] = $form_state->getValue(['absolute_position', 'x']);
    $this->configuration['y'] = $form_state->getValue(['absolute_position', 'y']);
    $this->configuration['offset_x'] = $form_state->getValue(['offset_position', 'offset_x']);
    $this->configuration['offset_y'] = $form_state->getValue(['offset_position', 'offset_y']);
    $this->configuration['smart'] = (bool) $form_state->getValue('smart');
    $this->configuration['safe'] = (bool) $form_state->getValue('safe');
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
    $w = $this->configuration['crop_width'];
    $h = $this->configuration['crop_height'];
    if (is_numeric($w) && is_numeric($h) && !str_contains($w, ':')) {
      $dimensions['width'] = (int) $w;
      $dimensions['height'] = (int) $h;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $parts = [];
    if ($this->configuration['crop_width'] && $this->configuration['crop_height']) {
      $parts[] = $this->configuration['crop_width'] . 'x' . $this->configuration['crop_height'];
    }
    if ($this->configuration['smart']) {
      $parts[] = 'smart';
    }

    $summary = [
      '#markup' => implode(', ', $parts) ?: $this->t('No crop configured'),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    $w = $this->configuration['crop_width'];
    $h = $this->configuration['crop_height'];

    if (empty($w) && empty($h)) {
      return [];
    }

    // Build the crop value: width,height or aspect:ratio.
    $crop_parts = [];
    if (!empty($w) && !empty($h)) {
      // Check if it's an aspect ratio (contains ':') or pixel dimensions.
      if (str_contains($w, ':') || str_contains($h, ':')) {
        $crop_parts[] = $w . ':' . $h;
      }
      else {
        $crop_parts[] = $w . ',' . $h;
      }
    }
    elseif (!empty($w)) {
      $crop_parts[] = $w;
    }

    // Add position.
    $position_mode = $this->configuration['position_mode'];
    if ($position_mode === 'absolute') {
      if (!empty($this->configuration['x'])) {
        $crop_parts[] = 'x' . $this->configuration['x'];
      }
      if (!empty($this->configuration['y'])) {
        $crop_parts[] = 'y' . $this->configuration['y'];
      }
    }
    elseif ($position_mode === 'offset') {
      if ($this->configuration['offset_x'] !== '' && $this->configuration['offset_x'] !== NULL) {
        $crop_parts[] = 'offset-x' . $this->configuration['offset_x'];
      }
      if ($this->configuration['offset_y'] !== '' && $this->configuration['offset_y'] !== NULL) {
        $crop_parts[] = 'offset-y' . $this->configuration['offset_y'];
      }
    }

    // Add smart or safe mode.
    if ($this->configuration['smart']) {
      $crop_parts[] = 'smart';
    }
    elseif ($this->configuration['safe']) {
      $crop_parts[] = 'safe';
    }

    return ['crop' => implode(',', $crop_parts)];
  }

}
