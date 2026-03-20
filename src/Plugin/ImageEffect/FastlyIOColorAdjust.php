<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Adjusts brightness, contrast, saturation, and black & white via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_color_adjust',
  label: new TranslatableMarkup('Fastly IO: Color Adjustment'),
  description: new TranslatableMarkup('Adjust brightness, contrast, saturation, and convert to black & white via Fastly IO.'),
)]
class FastlyIOColorAdjust extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'brightness' => '',
      'contrast' => '',
      'saturation' => '',
      'black_white' => FALSE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['brightness'] = [
      '#type' => 'number',
      '#title' => $this->t('Brightness'),
      '#description' => $this->t('Adjust brightness. Values from -100 to 100. 0 = no change.'),
      '#default_value' => $this->configuration['brightness'],
      '#min' => -100,
      '#max' => 100,
      '#step' => 1,
    ];

    $form['contrast'] = [
      '#type' => 'number',
      '#title' => $this->t('Contrast'),
      '#description' => $this->t('Adjust contrast. Values from -100 to 100. 0 = no change.'),
      '#default_value' => $this->configuration['contrast'],
      '#min' => -100,
      '#max' => 100,
      '#step' => 1,
    ];

    $form['saturation'] = [
      '#type' => 'number',
      '#title' => $this->t('Saturation'),
      '#description' => $this->t('Adjust saturation. Values from -100 to 100. 0 = no change.'),
      '#default_value' => $this->configuration['saturation'],
      '#min' => -100,
      '#max' => 100,
      '#step' => 1,
    ];

    $form['black_white'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Convert to black & white'),
      '#description' => $this->t('Convert the image to grayscale.'),
      '#default_value' => $this->configuration['black_white'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['brightness'] = $form_state->getValue('brightness');
    $this->configuration['contrast'] = $form_state->getValue('contrast');
    $this->configuration['saturation'] = $form_state->getValue('saturation');
    $this->configuration['black_white'] = (bool) $form_state->getValue('black_white');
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
    // Color adjustments don't change dimensions.
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $parts = [];
    if ($this->configuration['brightness'] !== '' && $this->configuration['brightness'] !== NULL) {
      $parts[] = 'brightness:' . $this->configuration['brightness'];
    }
    if ($this->configuration['contrast'] !== '' && $this->configuration['contrast'] !== NULL) {
      $parts[] = 'contrast:' . $this->configuration['contrast'];
    }
    if ($this->configuration['saturation'] !== '' && $this->configuration['saturation'] !== NULL) {
      $parts[] = 'saturation:' . $this->configuration['saturation'];
    }
    if ($this->configuration['black_white']) {
      $parts[] = 'B&W';
    }

    $summary = [
      '#markup' => implode(', ', $parts) ?: $this->t('No adjustments'),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    $params = [];

    if ($this->configuration['brightness'] !== '' && $this->configuration['brightness'] !== NULL) {
      $params['brightness'] = $this->configuration['brightness'];
    }
    if ($this->configuration['contrast'] !== '' && $this->configuration['contrast'] !== NULL) {
      $params['contrast'] = $this->configuration['contrast'];
    }
    if ($this->configuration['saturation'] !== '' && $this->configuration['saturation'] !== NULL) {
      $params['saturation'] = $this->configuration['saturation'];
    }
    if ($this->configuration['black_white']) {
      $params['bw'] = 'true';
    }

    return $params;
  }

}
