<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Controls metadata preservation via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_metadata',
  label: new TranslatableMarkup('Fastly IO: Metadata'),
  description: new TranslatableMarkup('Control which metadata (EXIF, XMP, C2PA) is preserved or stripped from images.'),
)]
class FastlyIOMetadata extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'metadata' => 'none',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['metadata'] = [
      '#type' => 'select',
      '#title' => $this->t('Metadata handling'),
      '#description' => $this->t('Control which metadata fields are preserved during transformation.'),
      '#default_value' => $this->configuration['metadata'],
      '#options' => [
        'none' => $this->t('Strip all metadata (default)'),
        'keep' => $this->t('Keep all metadata'),
        'copyright' => $this->t('Keep copyright info only'),
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['metadata'] = $form_state->getValue('metadata');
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
    $labels = [
      'none' => 'Strip all',
      'keep' => 'Keep all',
      'copyright' => 'Copyright only',
    ];

    $summary = [
      '#markup' => $labels[$this->configuration['metadata']] ?? 'Strip all',
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    if ($this->configuration['metadata'] === 'none') {
      return ['metadata' => 'none'];
    }
    if ($this->configuration['metadata'] === 'keep') {
      return ['metadata' => 'keep'];
    }
    if ($this->configuration['metadata'] === 'copyright') {
      return ['metadata' => 'copyright'];
    }
    return [];
  }

}
