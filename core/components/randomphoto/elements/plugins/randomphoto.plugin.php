<?php

/**
 * RandomPhoto Plugin
 *
 * @package randomphoto
 * @subpackage plugin
 *
 * @var modX $modx
 * @var array $scriptProperties
 */

$className = 'TreehillStudio\RandomPhoto\Plugins\Events\\' . $modx->event->name;

$corePath = $modx->getOption('randomphoto.core_path', null, $modx->getOption('core_path') . 'components/randomphoto/');
require_once $corePath . 'vendor/autoload.php';

if (class_exists($className)) {
    $handler = new $className($modx, $scriptProperties);
    if (get_class($handler) == $className) {
        $handler->run();
    } else {
        $modx->log(xPDO::LOG_LEVEL_ERROR, $className . ' could not be initialized!', '', 'RandomPhoto Plugin');
    }
} else {
    $modx->log(xPDO::LOG_LEVEL_ERROR, $className . ' was not found!', '', 'RandomPhoto Plugin');
}

return;
