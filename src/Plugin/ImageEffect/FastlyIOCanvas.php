<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Controls canvas expansion and padding via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_canvas',
  label: new TranslatableMarkup('Fastly IO: Canvas & Padding'),
  description: new TranslatableMarkup('Expand the canvas or add padding around images via Fastly IO. Supports background color.'),
)]
class FastlyIOCanvas extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'mode' => 'pad',
      'width' => '',
      'height' => '',
      'position_mode' => 'none',
      'x' => '',
      'y' => '',
      'offset_x' => '',
      'offset_y' => '',
      'bg_color' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Mode'),
      '#default_value' => $this->configuration['mode'],
      '#options' => [
        'pad' => $this->t('Pad - add pixels to edges (CSS shorthand)'),
        'canvas' => $this->t('Canvas - expand to specific dimensions'),
      ],
    ];

    $form['pad_values'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Padding values'),
      '#description' => $this->t('CSS shorthand: 1 value = all sides, 2 values = top/bottom + left/right, 4 values = top, right, bottom, left.'),
      '#states' => [
        'visible' => [
          ':input[name="data[mode]"]' => ['value' => 'pad'],
        ],
      ],
    ];

    $form['pad_values']['width'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Padding'),
      '#description' => $this->t('e.g., "20" (all sides), "10,20" (top/bottom, left/right), "10,20,30,40" (top, right, bottom, left). Pixels or decimals for percentages.'),
      '#default_value' => $this->configuration['width'],
      '#size' => 30,
    ];

    $form['canvas_values'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Canvas dimensions'),
      '#states' => [
        'visible' => [
          ':input[name="data[mode]"]' => ['value' => 'canvas'],
        ],
      ],
    ];

    $form['canvas_values']['height'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Canvas size'),
      '#description' => $this->t('Pixel dimensions (e.g., "800,600") or aspect ratio (e.g., "16:9").'),
      '#default_value' => $this->configuration['height'],
      '#size' => 20,
    ];

    $form['canvas_position'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Image position within canvas'),
      '#states' => [
        'visible' => [
          ':input[name="data[mode]"]' => ['value' => 'canvas'],
        ],
      ],
    ];

    $form['canvas_position']['position_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Position mode'),
      '#default_value' => $this->configuration['position_mode'],
      '#options' => [
        'none' => $this->t('Center (default)'),
        'absolute' => $this->t('Absolute (x, y coordinates)'),
        'offset' => $this->t('Offset (percentage distribution)'),
      ],
    ];

    $form['canvas_position']['x'] = [
      '#type' => 'textfield',
      '#title' => $this->t('X position'),
      '#default_value' => $this->configuration['x'],
      '#size' => 10,
      '#states' => [
        'visible' => [
          ':input[name="data[canvas_position][position_mode]"]' => ['value' => 'absolute'],
        ],
      ],
    ];

    $form['canvas_position']['y'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Y position'),
      '#default_value' => $this->configuration['y'],
      '#size' => 10,
      '#states' => [
        'visible' => [
          ':input[name="data[canvas_position][position_mode]"]' => ['value' => 'absolute'],
        ],
      ],
    ];

    $form['canvas_position']['offset_x'] = [
      '#type' => 'number',
      '#title' => $this->t('Offset X (%)'),
      '#default_value' => $this->configuration['offset_x'],
      '#min' => 0,
      '#max' => 100,
      '#states' => [
        'visible' => [
          ':input[name="data[canvas_position][position_mode]"]' => ['value' => 'offset'],
        ],
      ],
    ];

    $form['canvas_position']['offset_y'] = [
      '#type' => 'number',
      '#title' => $this->t('Offset Y (%)'),
      '#default_value' => $this->configuration['offset_y'],
      '#min' => 0,
      '#max' => 100,
      '#states' => [
        'visible' => [
          ':input[name="data[canvas_position][position_mode]"]' => ['value' => 'offset'],
        ],
      ],
    ];

    $form['bg_color'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Background color'),
      '#description' => $this->t('Hex color without #. e.g., "ff0000" for red, "000000cc" for semi-transparent black (with alpha). Default: white (or transparent if format supports it).'),
      '#default_value' => $this->configuration['bg_color'],
      '#size' => 10,
      '#maxlength' => 8,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['mode'] = $form_state->getValue('mode');
    $this->configuration['width'] = $form_state->getValue(['pad_values', 'width']);
    $this->configuration['height'] = $form_state->getValue(['canvas_values', 'height']);
    $this->configuration['position_mode'] = $form_state->getValue(['canvas_position', 'position_mode']);
    $this->configuration['x'] = $form_state->getValue(['canvas_position', 'x']);
    $this->configuration['y'] = $form_state->getValue(['canvas_position', 'y']);
    $this->configuration['offset_x'] = $form_state->getValue(['canvas_position', 'offset_x']);
    $this->configuration['offset_y'] = $form_state->getValue(['canvas_position', 'offset_y']);
    $this->configuration['bg_color'] = $form_state->getValue('bg_color');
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
    // Canvas/pad may change dimensions but we can't predict without knowing
    // the original image size for percentage-based values.
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $mode = $this->configuration['mode'];
    $parts = [$mode];
    if ($mode === 'pad' && !empty($this->configuration['width'])) {
      $parts[] = $this->configuration['width'];
    }
    elseif ($mode === 'canvas' && !empty($this->configuration['height'])) {
      $parts[] = $this->configuration['height'];
    }
    if (!empty($this->configuration['bg_color'])) {
      $parts[] = '#' . $this->configuration['bg_color'];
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
    $mode = $this->configuration['mode'];

    if ($mode === 'pad' && !empty($this->configuration['width'])) {
      $params['pad'] = $this->configuration['width'];
    }
    elseif ($mode === 'canvas' && !empty($this->configuration['height'])) {
      $canvas_parts = [$this->configuration['height']];

      $pos_mode = $this->configuration['position_mode'];
      if ($pos_mode === 'absolute') {
        if (!empty($this->configuration['x'])) {
          $canvas_parts[] = 'x' . $this->configuration['x'];
        }
        if (!empty($this->configuration['y'])) {
          $canvas_parts[] = 'y' . $this->configuration['y'];
        }
      }
      elseif ($pos_mode === 'offset') {
        if ($this->configuration['offset_x'] !== '' && $this->configuration['offset_x'] !== NULL) {
          $canvas_parts[] = 'offset-x' . $this->configuration['offset_x'];
        }
        if ($this->configuration['offset_y'] !== '' && $this->configuration['offset_y'] !== NULL) {
          $canvas_parts[] = 'offset-y' . $this->configuration['offset_y'];
        }
      }

      $params['canvas'] = implode(',', $canvas_parts);
    }

    if (!empty($this->configuration['bg_color'])) {
      $params['bg-color'] = $this->configuration['bg_color'];
    }

    return $params;
  }

}
