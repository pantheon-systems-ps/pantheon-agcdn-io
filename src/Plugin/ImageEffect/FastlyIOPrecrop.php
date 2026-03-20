<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Pre-crops an image before other transformations via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_precrop',
  label: new TranslatableMarkup('Fastly IO: Pre-crop'),
  description: new TranslatableMarkup('Remove pixels from an image before any other transformations. Processed first in the pipeline.'),
)]
class FastlyIOPrecrop extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'top' => '',
      'right' => '',
      'bottom' => '',
      'left' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['info'] = [
      '#markup' => '<p>' . $this->t('Pre-crop removes pixels <strong>before</strong> any other Fastly IO transformations. Useful for removing unwanted borders or letterboxing before resizing.') . '</p>',
    ];

    $form['top'] = [
      '#type' => 'number',
      '#title' => $this->t('Top'),
      '#description' => $this->t('Pixels to remove from top.'),
      '#default_value' => $this->configuration['top'],
      '#min' => 0,
    ];

    $form['right'] = [
      '#type' => 'number',
      '#title' => $this->t('Right'),
      '#description' => $this->t('Pixels to remove from right.'),
      '#default_value' => $this->configuration['right'],
      '#min' => 0,
    ];

    $form['bottom'] = [
      '#type' => 'number',
      '#title' => $this->t('Bottom'),
      '#description' => $this->t('Pixels to remove from bottom.'),
      '#default_value' => $this->configuration['bottom'],
      '#min' => 0,
    ];

    $form['left'] = [
      '#type' => 'number',
      '#title' => $this->t('Left'),
      '#description' => $this->t('Pixels to remove from left.'),
      '#default_value' => $this->configuration['left'],
      '#min' => 0,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['top'] = $form_state->getValue('top');
    $this->configuration['right'] = $form_state->getValue('right');
    $this->configuration['bottom'] = $form_state->getValue('bottom');
    $this->configuration['left'] = $form_state->getValue('left');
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
    // Pre-crop reduces dimensions by the specified amounts.
    if (isset($dimensions['width'])) {
      $left = (int) ($this->configuration['left'] ?: 0);
      $right = (int) ($this->configuration['right'] ?: 0);
      $dimensions['width'] = max(0, $dimensions['width'] - $left - $right);
    }
    if (isset($dimensions['height'])) {
      $top = (int) ($this->configuration['top'] ?: 0);
      $bottom = (int) ($this->configuration['bottom'] ?: 0);
      $dimensions['height'] = max(0, $dimensions['height'] - $top - $bottom);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $parts = [];
    foreach (['top', 'right', 'bottom', 'left'] as $side) {
      if (!empty($this->configuration[$side])) {
        $parts[] = $side . ':' . $this->configuration[$side] . 'px';
      }
    }

    $summary = [
      '#markup' => $parts ? implode(', ', $parts) : $this->t('No pre-crop configured'),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    $top = $this->configuration['top'] ?: '0';
    $right = $this->configuration['right'] ?: '0';
    $bottom = $this->configuration['bottom'] ?: '0';
    $left = $this->configuration['left'] ?: '0';

    if ($top === '0' && $right === '0' && $bottom === '0' && $left === '0') {
      return [];
    }

    return ['precrop' => $top . ',' . $right . ',' . $bottom . ',' . $left];
  }

}
