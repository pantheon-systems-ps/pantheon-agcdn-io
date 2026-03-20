<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Sets device pixel ratio via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_dpr',
  label: new TranslatableMarkup('Fastly IO: Device Pixel Ratio'),
  description: new TranslatableMarkup('Serve correctly sized images for high-DPI displays via Fastly IO dpr parameter.'),
)]
class FastlyIODpr extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'dpr' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['dpr'] = [
      '#type' => 'select',
      '#title' => $this->t('Device pixel ratio'),
      '#description' => $this->t('Multiplier for width/height values to serve retina-quality images. Use with width/height resize effects.'),
      '#default_value' => $this->configuration['dpr'],
      '#empty_option' => $this->t('- None (1x) -'),
      '#options' => [
        '1' => '1x (standard)',
        '1.5' => '1.5x',
        '2' => '2x (retina)',
        '3' => '3x (super retina)',
        '4' => '4x',
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['dpr'] = $form_state->getValue('dpr');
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
    if (!empty($this->configuration['dpr'])) {
      $dpr = (float) $this->configuration['dpr'];
      if (isset($dimensions['width'])) {
        $dimensions['width'] = (int) ($dimensions['width'] * $dpr);
      }
      if (isset($dimensions['height'])) {
        $dimensions['height'] = (int) ($dimensions['height'] * $dpr);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $summary = [
      '#markup' => $this->configuration['dpr'] ? $this->configuration['dpr'] . 'x' : $this->t('No DPR set'),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    if (empty($this->configuration['dpr']) || $this->configuration['dpr'] === '1') {
      return [];
    }
    return ['dpr' => $this->configuration['dpr']];
  }

}
