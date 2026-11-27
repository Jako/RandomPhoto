<?php
/**
 * @package randomphoto
 * @subpackage plugin
 */

namespace TreehillStudio\RandomPhoto\Plugins\Events;

use TreehillStudio\RandomPhoto\Plugins\LoginPhoto;

class OnManagerLoginFormRender extends LoginPhoto
{
    /**
     * {@inheritDoc}
     * @return void
     */
    public function process()
    {
        // The demo photo is not cached, so that new photos are used immediately
        $url = $this->getPhotoUrl() ?: $this->randomphoto->getDemoPhotoUrl();
        $this->modx->controller->setPlaceholder('background', $url);
    }
}
