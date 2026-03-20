<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Applies blur and sharpen filters via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_filters',
  label: new TranslatableMarkup('Fastly IO: Blur & Sharpen'),
  description: new TranslatableMarkup('Apply blur and sharpen filters to images via Fastly IO.'),
)]
class FastlyIOFilters extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'blur' => '',
      'sharpen' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['blur'] = [
      '#type' => 'number',
      '#title' => $this->t('Blur'),
      '#description' => $this->t('Blur radius. Higher values = more blur. Range: 0.5 to 1000.'),
      '#default_value' => $this->configuration['blur'],
      '#min' => 0.5,
      '#max' => 1000,
      '#step' => 0.5,
    ];

    $form['sharpen'] = [
      '#type' => 'number',
      '#title' => $this->t('Sharpen'),
      '#description' => $this->t('Sharpen amount. Higher values = more sharpening. Range: 0 to 100.'),
      '#default_value' => $this->configuration['sharpen'],
      '#min' => 0,
      '#max' => 100,
      '#step' => 1,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['blur'] = $form_state->getValue('blur');
    $this->configuration['sharpen'] = $form_state->getValue('sharpen');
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
    // Filters don't change dimensions.
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $parts = [];
    if ($this->configuration['blur'] !== '' && $this->configuration['blur'] !== NULL) {
      $parts[] = 'blur:' . $this->configuration['blur'];
    }
    if ($this->configuration['sharpen'] !== '' && $this->configuration['sharpen'] !== NULL) {
      $parts[] = 'sharpen:' . $this->configuration['sharpen'];
    }

    $summary = [
      '#markup' => implode(', ', $parts) ?: $this->t('No filters'),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    $params = [];

    if ($this->configuration['blur'] !== '' && $this->configuration['blur'] !== NULL) {
      $params['blur'] = $this->configuration['blur'];
    }
    if ($this->configuration['sharpen'] !== '' && $this->configuration['sharpen'] !== NULL) {
      $params['sharpen'] = $this->configuration['sharpen'];
    }

    return $params;
  }

}
