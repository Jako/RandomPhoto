<?php
/**
 * Abstract plugin of the login screen events
 *
 * @package randomphoto
 * @subpackage plugin
 */

namespace TreehillStudio\RandomPhoto\Plugins;

use MODX\Revolution\Sources\modMediaSource;
use Throwable;
use xPDO\xPDO;

/**
 * Class LoginPhoto
 */
abstract class LoginPhoto extends Plugin
{
    /**
     * The photo URL is shared by the events of one request
     * @var string|null $photoUrl
     */
    private static $photoUrl = null;

    /**
     * Get the URL of the current photo.
     *
     * @return string The URL or an empty string, if there is no usable photo and the demo photo has to be used
     */
    protected function getPhotoUrl(): string
    {
        if (self::$photoUrl === null) {
            self::$photoUrl = $this->findPhotoUrl();
        }

        return self::$photoUrl;
    }

    /**
     * Get the URL of the photo of the day.
     *
     * @return string The URL or an empty string, if there is no usable photo
     */
    private function findPhotoUrl(): string
    {
        $sourceId = (int)$this->randomphoto->getOption('mediasource') ?: 1;

        /** @var modMediaSource $source */
        $source = $this->modx->getObject(modMediaSource::class, $sourceId);
        if (!$source || !$source->getWorkingContext() || !$source->initialize()) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'RandomPhoto: could not load media source ' . $sourceId);
            return '';
        }

        try {
            $image = $this->getImageOfTheDay($source, $sourceId);

            return ($image !== '') ? (string)$source->getObjectUrl(implode('/', array_map('rawurlencode', explode('/', $image)))) : '';
        } catch (Throwable $e) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'RandomPhoto: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Get the cached image of the current interval or choose and resize a new one.
     *
     * @param modMediaSource $source The initialized media source
     * @param int $sourceId
     * @return string The path of the image in the media source or an empty string, if there are no photos
     */
    private function getImageOfTheDay($source, int $sourceId): string
    {
        // The interval starts at midnight server time, if a day is a multiple of it
        $interval = max(0, (int)$this->randomphoto->getOption('interval'));
        $settings = [
            'period' => $interval ? intdiv(time() + (int)date('Z'), $interval * 60) : 0,
            'source' => $sourceId,
            'folder' => trim($this->randomphoto->getOption('folder') ?: 'assets/images/randomphoto/', '/'),
            'width' => max(0, (int)$this->randomphoto->getOption('width')),
            'height' => max(0, (int)$this->randomphoto->getOption('height')),
            'crop_path' => $this->randomphoto->getOption('crop_path') ?: 'crop/',
            'min_width' => max(0, (int)$this->randomphoto->getOption('min_width')),
            'min_height' => max(0, (int)$this->randomphoto->getOption('min_height')),
        ];

        // Use the filesystem directly, since the file list methods of the media
        // source need manager permissions. Nobody has this on the login screen.
        $filesystem = $source->getFilesystem();
        $cacheManager = $this->modx->getCacheManager();

        // An interval of 0 chooses a new photo on every page load
        $cached = $interval ? $cacheManager->get('photo', $this->randomphoto->cacheOptions) : null;
        if (is_array($cached) && ($cached['settings'] ?? null) === $settings && $filesystem->fileExists($cached['image'])) {
            return $cached['image'];
        }

        $photos = $this->getPhotoFiles($filesystem, $sourceId, $settings['folder'], $settings['crop_path']);
        if (empty($photos)) {
            $this->modx->log(xPDO::LOG_LEVEL_WARN, 'RandomPhoto: no photos found in folder "' . $settings['folder'] . '" of media source ' . $sourceId);
            return '';
        }

        $photo = $this->choosePhoto($source, $photos, $settings['min_width'], $settings['min_height']);
        if ($photo === '') {
            $this->modx->log(xPDO::LOG_LEVEL_WARN, 'RandomPhoto: no photo with the minimum size of ' . $settings['min_width'] . ' x ' . $settings['min_height'] . ' pixels found in folder "' . $settings['folder'] . '" of media source ' . $sourceId);
            return '';
        }

        $image = $this->randomphoto->cropPhoto($source, $photo, $settings['width'], $settings['height'], $settings['crop_path']);
        $cached = [
            'settings' => $settings,
            'image' => $image
        ];
        if ($interval) {
            $cacheManager->set('photo', $cached, $interval * 60, $this->randomphoto->cacheOptions);
        }

        return $image;
    }

    /**
     * Get the photo files of the folder and its subfolders. The list is cached for one day, since listing large folders
     * is slow.
     *
     * @param \League\Flysystem\FilesystemOperator $filesystem
     * @param int $sourceId
     * @param string $folder
     * @param string $cropFolder
     * @return string[] The paths of the photos in the media source
     */
    private function getPhotoFiles($filesystem, int $sourceId, string $folder, string $cropFolder): array
    {
        $cacheManager = $this->modx->getCacheManager();
        $settings = [$sourceId, $folder, $cropFolder];
        $cached = $cacheManager->get('files', $this->randomphoto->cacheOptions);
        if (is_array($cached) && ($cached['settings'] ?? null) === $settings) {
            return $cached['files'];
        }

        // The resized photos in the crop folder must not be used as photos
        $cropPath = trim($cropFolder, '/');
        $cropPath = (($cropPath === '') ? 'crop' : $cropPath) . '/';

        $photos = [];
        foreach ($filesystem->listContents($folder, true) as $item) {
            $path = ltrim($item->path(), '/');
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            // Hidden files and folders are skipped
            $hidden = strpos('/' . $path, '/.') !== false;
            if ($item->isFile() && !$hidden && strpos($path, $cropPath) !== 0 && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $photos[] = $item->path();
            }
        }

        // An empty list is not cached, so that the first photos are used immediately
        if ($photos) {
            $cached = ['settings' => $settings, 'files' => $photos];
            $cacheManager->set('files', $cached, 24 * 60 * 60, $this->randomphoto->cacheOptions);
        }

        return $photos;
    }

    /**
     * Choose a random photo that has the minimum size.
     *
     * @param modMediaSource $source The initialized media source
     * @param string[] $photos The paths of the photos in the media source
     * @param int $minWidth
     * @param int $minHeight
     * @return string The path of the photo or an empty string, if no photo is large enough
     */
    private function choosePhoto($source, array $photos, int $minWidth, int $minHeight): string
    {
        shuffle($photos);

        // Only read photos until a suitable one is found
        $filesystem = $source->getFilesystem();
        foreach ($photos as $photo) {
            // The cached file list could contain deleted photos, it is created again on the next page load
            if (!$filesystem->fileExists($photo)) {
                $this->modx->getCacheManager()->delete('files', $this->randomphoto->cacheOptions);
                continue;
            }
            if (!$minWidth && !$minHeight) {
                return $photo;
            }
            $size = $this->randomphoto->getPhotoSize($source, $photo);
            if ($size && $size[0] >= $minWidth && $size[1] >= $minHeight) {
                return $photo;
            }
        }

        return '';
    }
}
