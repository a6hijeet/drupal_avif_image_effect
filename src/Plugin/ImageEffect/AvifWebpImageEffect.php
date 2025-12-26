<?php

declare(strict_types=1);

namespace Drupal\drupal_avif_image_effect\Plugin\ImageEffect;

use Drupal\Core\Image\ImageInterface;
use Drupal\Core\ImageToolkit\ImageToolkitManager;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Attribute\ImageEffect;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\image\ImageEffectBase;
use Psr\Log\LoggerInterface;

/**
 * Converts an image resource to AVIF, with WebP fallback, else original.
 */
#[ImageEffect(
  id: "image_convert_avif_webp",
  label: new TranslatableMarkup("Convert to AVIF/WebP (with fallback)"),
  description: new TranslatableMarkup("Converts an image to AVIF if supported, otherwise WebP. Falls back to original format if neither are supported."),
)]
class AvifWebpImageEffect extends ImageEffectBase {

  /**
   * The image toolkit manager.
   *
   * @var \Drupal\Core\ImageToolkit\ImageToolkitManager
   */
  protected ImageToolkitManager $imageToolkitManager;

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, LoggerInterface $logger, ImageToolkitManager $imageToolkitManager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $logger);
    $this->imageToolkitManager = $imageToolkitManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
   return new static(
    $configuration,
    $plugin_id,
    $plugin_definition,
    $container->get('logger.factory')->get('image'),
    $container->get('image.toolkit.manager'),
   );
  }

  /**
   * {@inheritdoc}
   */
  public function applyEffect(ImageInterface $image) {
    // If avif supported.
    if ($this->isAvifSupported() && $image->convert('avif')) {
      return TRUE;
    }

    // Fallbakc to WebP.
    if ($this->isWebpSupported() && $image->convert('webp')) {
      return TRUE;
    }

    // Neither AVIF nor WebP supported -> no derivative.
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function getDerivativeExtension($extension) {
    if ($this->isAvifSupported()) {
      return 'avif';
    }

    if ($this->isWebpSupported()) {
      return 'webp';
    }

    return $extension;
  }

  /**
   * Is AVIF supported by the image toolkit.
   */
  protected function isAvifSupported(): bool {
    return in_array('avif', $this->imageToolkitManager->getDefaultToolkit()->getSupportedExtensions());
  }

  /**
   * Is AVIF supported by the image toolkit.
   */
  protected function isWebpSupported(): bool {
    return in_array('webp', $this->imageToolkitManager->getDefaultToolkit()->getSupportedExtensions());
  }

}
