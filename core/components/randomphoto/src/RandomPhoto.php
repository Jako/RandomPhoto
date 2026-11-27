<?php
/**
 * RandomPhoto
 *
 * Copyright 2026 by Treehill Studio
 *
 * @package randomphoto
 * @subpackage classfile
 */

namespace TreehillStudio\RandomPhoto;

use MODX\Revolution\modX;
use MODX\Revolution\Sources\modMediaSource;
use Throwable;
use TreehillStudio\RandomPhoto\Helper\ImageCrop;
use TreehillStudio\RandomPhoto\Helper\ImageOrientation;
use xPDO\xPDO;

/**
 * Class RandomPhoto
 */
class RandomPhoto
{
    /**
     * A reference to the modX instance
     * @var modX $modx
     */
    public $modx;

    /**
     * The namespace
     * @var string $namespace
     */
    public $namespace = 'randomphoto';

    /**
     * The version
     * @var string $version
     */
    public $version = '1.0.0';

    /**
     * The default options
     * @var array $options
     */
    public $options = [
        'mediasource' => 1,
        'folder' => 'assets/images/randomphoto/',
        'width' => 1920,
        'height' => 1080,
        'crop_path' => 'crop/',
        'min_width' => 0,
        'min_height' => 0,
        'message' => '',
        'interval' => 1440,
    ];

    /**
     * The class cache options
     * @var array $cacheOptions
     */
    public $cacheOptions;

    /**
     * RandomPhoto constructor
     *
     * @param modX $modx A reference to the modX instance.
     */
    public function __construct(modX $modx)
    {
        $this->modx = $modx;
        $this->cacheOptions = [xPDO::OPT_CACHE_KEY => $this->namespace];
        $this->modx->lexicon->load($this->namespace . ':default');
    }

    /**
     * Get a namespaced system setting or its default value.
     *
     * @param string $key The option key without namespace
     * @return mixed
     */
    public function getOption(string $key)
    {
        return $this->modx->getOption($this->namespace . '.' . $key, null, $this->options[$key] ?? null);
    }

    /**
     * Get the URL of the demo photo, that is used if there is no usable photo in the media source.
     *
     * @return string
     */
    public function getDemoPhotoUrl(): string
    {
        $assetsUrl = $this->modx->getOption($this->namespace . '.assets_url', null, $this->modx->getOption('assets_url') . 'components/' . $this->namespace . '/');

        return $assetsUrl . 'img/demo.jpg';
    }

    /**
     * Get the width and height of a photo as it is displayed, i.e. with the EXIF orientation applied.
     *
     * @param modMediaSource $source The initialized media source
     * @param string $photo The path of the photo in the media source
     * @return int[]|null The width and height or null, if the photo could not be read
     */
    public function getPhotoSize($source, string $photo): ?array
    {
        try {
            $content = $source->getFilesystem()->read($photo);
            $size = getimagesizefromstring($content);
            if (!$size) {
                return null;
            }
            // The sides of rotated photos have to be swapped
            if ($size['mime'] === 'image/jpeg') {
                $orientation = ImageOrientation::get(substr($content, 0, ImageOrientation::HEADER_LENGTH));
                if (ImageOrientation::isRotated($orientation)) {
                    return [$size[1], $size[0]];
                }
            }
            return [$size[0], $size[1]];
        } catch (Throwable $e) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'RandomPhoto: could not read ' . $photo . ': ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Center crop and resize a photo with the cropper taken from Image+.
     *
     * @param modMediaSource $source The initialized media source
     * @param string $photo The path of the photo in the media source
     * @param int $width
     * @param int $height
     * @param string $cropPath The folder of the resized photos in the media source
     * @return string The path of the resized photo. The original photo is returned, if no size is configured, no change
     * is necessary or the resized photo could not be created.
     */
    public function cropPhoto($source, string $photo, int $width, int $height, string $cropPath): string
    {
        if (!$width && !$height) {
            return $photo;
        }

        try {
            $size = $this->getPhotoSize($source, $photo);
            if (!$size) {
                return $photo;
            }
            [$imageWidth, $imageHeight] = $size;

            $cropWidth = $imageWidth;
            $cropHeight = $imageHeight;
            if ($width && $height) {
                // The largest area with the target aspect ratio
                if ($imageWidth * $height > $imageHeight * $width) {
                    $cropWidth = max(1, (int)round($imageHeight * $width / $height));
                } else {
                    $cropHeight = max(1, (int)round($imageWidth * $height / $width));
                }
            }
            // Small photos are not enlarged
            $scale = min(1, $width ? $width / $cropWidth : $height / $cropHeight);
            $targetWidth = max(1, (int)round($cropWidth * $scale));
            $targetHeight = max(1, (int)round($cropHeight * $scale));
            if ($targetWidth === $imageWidth && $targetHeight === $imageHeight) {
                return $photo;
            }

            $imageCrop = new ImageCrop($this->modx, $cropPath);
            $result = $imageCrop->create($source, $photo, [
                'x' => (int)floor(($imageWidth - $cropWidth) / 2),
                'y' => (int)floor(($imageHeight - $cropHeight) / 2),
                'cropWidth' => $cropWidth,
                'cropHeight' => $cropHeight,
                'targetWidth' => $targetWidth,
                'targetHeight' => $targetHeight,
            ]);
            if (isset($result['error'])) {
                $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'RandomPhoto: could not resize ' . $photo . ': ' . $result['error']);
                return $photo;
            }

            return $result['image'];
        } catch (Throwable $e) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'RandomPhoto: could not resize ' . $photo . ': ' . $e->getMessage());
            return $photo;
        }
    }
}
