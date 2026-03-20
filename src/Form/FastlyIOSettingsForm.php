<?php

namespace Drupal\fastly_image_optimizer\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Settings form for Fastly Image Optimizer.
 */
class FastlyIOSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['fastly_image_optimizer.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'fastly_image_optimizer_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('fastly_image_optimizer.settings');

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Fastly IO URL rewriting'),
      '#description' => $this->t('When enabled, image styles using Fastly IO effects will generate Fastly IO URLs instead of local image derivatives.'),
      '#default_value' => $config->get('enabled'),
    ];

    $form['base_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Base URL override'),
      '#description' => $this->t('Override the base URL for images. Leave empty to use the default site URL. Example: <code>https://cdn.example.com</code>'),
      '#default_value' => $config->get('base_url'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('fastly_image_optimizer.settings')
      ->set('enabled', $form_state->getValue('enabled'))
      ->set('base_url', $form_state->getValue('base_url'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
