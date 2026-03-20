<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Controls image orientation via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_orientation',
  label: new TranslatableMarkup('Fastly IO: Orientation'),
  description: new TranslatableMarkup('Rotate or flip images via Fastly IO orientation parameter.'),
)]
class FastlyIOOrientation extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'orient' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['orient'] = [
      '#type' => 'select',
      '#title' => $this->t('Orientation'),
      '#description' => $this->t('By default, Fastly IO applies EXIF orientation metadata. Use this to force a specific orientation.'),
      '#default_value' => $this->configuration['orient'],
      '#empty_option' => $this->t('- Auto (EXIF) -'),
      '#options' => [
        'r' => $this->t('Rotate right (90 clockwise)'),
        'l' => $this->t('Rotate left (90 counter-clockwise)'),
        'h' => $this->t('Flip horizontal'),
        'v' => $this->t('Flip vertical'),
        'hv' => $this->t('Flip horizontal + vertical (180)'),
        '1' => $this->t('EXIF 1 - Default'),
        '2' => $this->t('EXIF 2 - Flip horizontal'),
        '3' => $this->t('EXIF 3 - Rotate 180'),
        '4' => $this->t('EXIF 4 - Flip vertical'),
        '5' => $this->t('EXIF 5 - Flip horizontal + rotate left'),
        '6' => $this->t('EXIF 6 - Rotate right'),
        '7' => $this->t('EXIF 7 - Flip horizontal + rotate right'),
        '8' => $this->t('EXIF 8 - Rotate left'),
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['orient'] = $form_state->getValue('orient');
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
    $orient = $this->configuration['orient'];
    if (in_array($orient, ['r', 'l', '5', '6', '7', '8'])) {
      // Rotations swap width and height.
      $temp = $dimensions['width'];
      $dimensions['width'] = $dimensions['height'];
      $dimensions['height'] = $temp;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $labels = [
      'r' => 'Rotate right',
      'l' => 'Rotate left',
      'h' => 'Flip H',
      'v' => 'Flip V',
      'hv' => 'Flip H+V',
    ];
    $orient = $this->configuration['orient'];

    $summary = [
      '#markup' => $labels[$orient] ?? ('EXIF ' . $orient),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    if (empty($this->configuration['orient'])) {
      return [];
    }
    return ['orient' => $this->configuration['orient']];
  }

}
