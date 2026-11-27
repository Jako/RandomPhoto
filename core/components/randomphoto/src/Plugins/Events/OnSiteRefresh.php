<?php
/**
 * @package randomphoto
 * @subpackage plugin
 */

namespace TreehillStudio\RandomPhoto\Plugins\Events;

use TreehillStudio\RandomPhoto\Plugins\Plugin;
use xPDO\xPDO;

class OnSiteRefresh extends Plugin
{
    /**
     * {@inheritDoc}
     * @return void
     */
    public function process()
    {
        $this->modx->log(xPDO::LOG_LEVEL_INFO, $this->modx->lexicon('randomphoto.clearing_photo'));
        $this->modx->getCacheManager()->delete('photo', $this->randomphoto->cacheOptions);
        $this->modx->getCacheManager()->delete('files', $this->randomphoto->cacheOptions);
    }
}
