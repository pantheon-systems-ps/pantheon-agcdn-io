<?php

namespace Drupal\fastly_image_optimizer;

/**
 * Interface for Fastly IO image effects.
 *
 * Image effect plugins that implement this interface can provide
 * Fastly IO URL parameters instead of local image processing.
 */
interface FastlyIOEffectInterface {

  /**
   * Returns the Fastly IO URL parameters for this effect.
   *
   * @return array
   *   An associative array of Fastly IO query parameter key-value pairs.
   */
  public function getIOParameters(): array;

}
