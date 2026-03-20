<?php

namespace Drupal\fastly_image_optimizer\Plugin\ImageEffect;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Drupal\image\ConfigurableImageEffectBase;
use Drupal\fastly_image_optimizer\FastlyIOEffectInterface;

/**
 * Trims pixels from image edges via Fastly IO.
 */
#[ImageEffect(
  id: 'fastly_io_trim',
  label: new TranslatableMarkup('Fastly IO: Trim'),
  description: new TranslatableMarkup('Remove pixels from image edges using CSS shorthand notation via Fastly IO.'),
)]
class FastlyIOTrim extends ConfigurableImageEffectBase implements FastlyIOEffectInterface {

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
      '#markup' => '<p>' . $this->t('Specify pixels or percentages (as decimals, e.g., 0.25 = 25%) to remove from each edge. Leave fields empty to skip that edge.') . '</p>',
    ];

    $form['top'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Top'),
      '#default_value' => $this->configuration['top'],
      '#size' => 10,
    ];

    $form['right'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Right'),
      '#default_value' => $this->configuration['right'],
      '#size' => 10,
    ];

    $form['bottom'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Bottom'),
      '#default_value' => $this->configuration['bottom'],
      '#size' => 10,
    ];

    $form['left'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Left'),
      '#default_value' => $this->configuration['left'],
      '#size' => 10,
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
    // Trim reduces dimensions but exact result depends on original size
    // when percentages are used.
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    $values = array_filter([
      $this->configuration['top'],
      $this->configuration['right'],
      $this->configuration['bottom'],
      $this->configuration['left'],
    ], fn($v) => $v !== '' && $v !== NULL);

    $summary = [
      '#markup' => $values ? 'trim: ' . implode(', ', $values) : $this->t('No trim configured'),
    ];
    $summary += parent::getSummary();
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function getIOParameters(): array {
    $top = $this->configuration['top'];
    $right = $this->configuration['right'];
    $bottom = $this->configuration['bottom'];
    $left = $this->configuration['left'];

    // Build CSS shorthand.
    if ($top === '' && $right === '' && $bottom === '' && $left === '') {
      return [];
    }

    // Use CSS shorthand: if all sides specified, use 4-value notation.
    // If only some, fill in what we can.
    $values = [];
    if ($top !== '' && $right !== '' && $bottom !== '' && $left !== '') {
      // All four values.
      if ($top === $right && $right === $bottom && $bottom === $left) {
        $values[] = $top;
      }
      elseif ($top === $bottom && $right === $left) {
        $values[] = $top;
        $values[] = $right;
      }
      else {
        $values = [$top, $right, $bottom, $left];
      }
    }
    elseif ($top !== '') {
      // Single value for all.
      $values[] = $top;
    }
    else {
      // Build from whatever is provided.
      $values = array_filter([$top ?: '0', $right ?: '0', $bottom ?: '0', $left ?: '0']);
    }

    return ['trim' => implode(',', $values)];
  }

}
