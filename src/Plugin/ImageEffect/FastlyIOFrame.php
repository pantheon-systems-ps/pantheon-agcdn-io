<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Extracts a frame from animated images via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_frame',
  label: new TranslatableMarkup('Fastly IO: Frame Extract'),
  description: new TranslatableMarkup('Extract a specific frame from animated GIFs via Fastly IO.'),
)]
class FastlyIOFrame extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'frame' => 1,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['frame'] = [
      '#type' => 'number',
      '#title' => $this->t('Frame number'),
      '#description' => $this->t('Extract this frame from an animated image. Use 1 for the first frame.'),
      '#default_value' => $this->configuration['frame'],
      '#min' => 1,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['frame'] = $form_state->getValue('frame');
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
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $summary = [
      '#markup' => $this->t('Frame @num', ['@num' => $this->configuration['frame']]),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    if (empty($this->configuration['frame'])) {
      return [];
    }
    return ['frame' => (int) $this->configuration['frame']];
  }

}
