# RandomPhoto

*A fresh view with every login.*

Shows a random photo from a media source folder on the MODX 3 login screen, changing daily or in a configurable interval.

## Requirements

- MODX Revolution 3.0.0-rc1 or later
- Requires PHP 7.4 or later with the GD extension.

## Usage

1. Upload your photos (jpg, jpeg, png, gif or webp) to `assets/images/randomphoto/` in the media source with the ID 1 (usually "Filesystem"). Photos in subfolders are used, too.

**Warning:** Large folders, especially on FTP or S3 media sources, slow down the login page, when the file list is created. The list is cached for one day, so added photos can take up to a day to appear. Use Manage > Clear Cache to use them immediately.
2. Open the manager login screen. A new photo is shown every day (server time), or in the interval of the `randomphoto.interval` system setting.

The files of the media source have to be publicly accessible by URL.

MODX shows the photo to the right of the login form and cuts off its edges to fill that area, depending on the window size. Photos in landscape format with the main motif in the middle work best.

## System Settings

- `randomphoto.mediasource`: Media source containing the photos (default: 1).
- `randomphoto.folder`: Folder with the photos, relative to the root of the media source (default: `assets/images/randomphoto/`).
- `randomphoto.width` and `randomphoto.height`: Size of the background in pixels (default: 1920 and 1080). The photo is cropped in the center to this aspect ratio and resized. Set one of them to 0 to resize without cropping, or both to 0 to use the original photo. Smaller photos are not enlarged.
- `randomphoto.min_width` and `randomphoto.min_height`: Only photos with at least this size in pixels are used (default: 0, no minimum). Rotated photos are measured as they are displayed.
- `randomphoto.crop_path`: Folder for the resized photos, relative to the root of the media source (default: `crop/`). The resized photos are not removed automatically.
- `randomphoto.message`: Message, i.e. a copyright notice, shown vertically at the top right of your photos. The placeholders `[[+year]]` and `[[+site_name]]` are replaced with the current year and the `site_name` system setting, i.e. `© [[+year]] [[+site_name]]`. The message is processed by the MODX parser, so other MODX tags work too. HTML is filtered: only the tags `a`, `br`, `i`, `em`, `b` and `strong` with the attribute `class` are allowed, and links additionally with `href`, `target` and `rel`. Links need a `http`, `https` or `mailto` URL. The word “Photos:” of the `randomphoto.photos` lexicon entry is put in front of the message. If empty (default), “© current year site name” is shown, using the `site_name` system setting. This default message can be changed in the `randomphoto.default_message` lexicon entry. The message is hidden on small screens, like the photo.
- `randomphoto.interval`: Minutes until a new photo is chosen (default: 1440, daily at midnight server time). With 0, a new photo is chosen and resized on every page load.

## Demo Photo

A demo photo is shown, if

- the folder is not found or contains no photos,
- all photos are smaller than the minimum size, or
- the media source could not be loaded.

The reason is written to the MODX log. The demo photo is always shown with the message “© current year Treehill Studio” of the `randomphoto.demo_message` lexicon entry.

## Cache

The current photo is cached. Use Manage > Clear Cache to choose a new random photo, i.e. after replacing or deleting photos.

## Development

The package is built with [GPM](https://github.com/theboxer/Git-Package-Management/tree/3.x) 3 and its configuration is in `_build/gpm.yaml`.

1. Create the autoloader after a fresh checkout: run `composer dump-autoload` in `core/components/randomphoto/`.
2. Build the package: run `./bin/gpm package:build randomphoto` in the GPM folder.

To create a new version, change `version` in `package.json`, run `npm run build:bump`, add the changelog entry and build the package.

If the extra is installed directly from this folder, check that the `randomphoto.core_path` and `randomphoto.assets_url` system settings point to it.

## Credits

The cropper in `core/components/randomphoto/src/Helper/` is taken from [Image+](https://github.com/Jako/ImagePlus).

## License

RandomPhoto is licensed under the GPL-2.0-or-later.
