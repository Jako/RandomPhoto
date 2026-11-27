<?php

/**
 * Setting lexicon entries for RandomPhoto
 *
 * @package randomphoto
 * @subpackage lexicon
 */

$_lang['setting_randomphoto.mediasource'] = 'Media Source';
$_lang['setting_randomphoto.mediasource_desc'] = 'Media source containing the photos. Its files have to be publicly accessible by URL.';
$_lang['setting_randomphoto.folder'] = 'Photo Folder';
$_lang['setting_randomphoto.folder_desc'] = 'Folder with the photos, relative to the root of the media source. Subfolders are included. Warning: large folders slow down the login page, when the file list is created. The list is cached for one day. Supported file types are jpg, jpeg, png, gif and webp. To immediately see a new random photo, use Manage > Clear Cache.';
$_lang['setting_randomphoto.width'] = 'Photo Width';
$_lang['setting_randomphoto.width_desc'] = 'Width of the login background in pixels. With a width and a height, the photo is cropped in the center to this aspect ratio. Set one of them to 0 to resize without cropping, or both to 0 to use the original photo. Smaller photos are not enlarged.';
$_lang['setting_randomphoto.height'] = 'Photo Height';
$_lang['setting_randomphoto.height_desc'] = 'Height of the login background in pixels. See the Photo Width setting.';
$_lang['setting_randomphoto.crop_path'] = 'Crop Folder';
$_lang['setting_randomphoto.crop_path_desc'] = 'Folder for the resized photos, relative to the root of the media source.';
$_lang['setting_randomphoto.min_width'] = 'Minimum Width';
$_lang['setting_randomphoto.min_width_desc'] = 'Only photos with at least this width in pixels are used. Set to 0 for no minimum.';
$_lang['setting_randomphoto.min_height'] = 'Minimum Height';
$_lang['setting_randomphoto.min_height_desc'] = 'Only photos with at least this height in pixels are used. Set to 0 for no minimum.';
$_lang['setting_randomphoto.message'] = 'Message';
$_lang['setting_randomphoto.message_desc'] = 'Message, i.e. a copyright notice, shown vertically at the top right of your photos. The placeholders [[+year]] and [[+site_name]] are replaced with the current year and the site name. Other MODX tags are processed, too, and the HTML tags a, br, i, em, b and strong are allowed, links need a http, https or mailto URL. The text of the randomphoto.photos lexicon entry (“Photos:”) is put in front of it. If empty, “© current year site name” is shown. The demo photo always has its own message.';
$_lang['setting_randomphoto.interval'] = 'Change Interval';
$_lang['setting_randomphoto.interval_desc'] = 'Minutes until a new random photo is chosen. 1440 (default) changes it daily at midnight server time, 60 every hour and 0 on every page load.';
