<?php
/**
 * Abstract plugin
 *
 * @package randomphoto
 * @subpackage plugin
 */

namespace TreehillStudio\RandomPhoto\Plugins;

use MODX\Revolution\modX;
use TreehillStudio\RandomPhoto\RandomPhoto;

/**
 * Class Plugin
 */
abstract class Plugin
{
    /** @var modX $modx */
    protected $modx;
    /** @var RandomPhoto $randomphoto */
    protected $randomphoto;
    /** @var array $scriptProperties */
    protected $scriptProperties;

    /**
     * Plugin constructor.
     *
     * @param $modx
     * @param $scriptProperties
     */
    public function __construct($modx, &$scriptProperties)
    {
        $this->scriptProperties = &$scriptProperties;
        $this->modx =& $modx;
        $this->randomphoto = new RandomPhoto($this->modx);
    }

    /**
     * Run the plugin event.
     */
    public function run()
    {
        $init = $this->init();
        if ($init !== true) {
            return;
        }

        $this->process();
    }

    /**
     * Initialize the plugin event.
     *
     * @return bool
     */
    public function init()
    {
        return true;
    }

    /**
     * Process the plugin event code.
     *
     * @return mixed
     */
    abstract public function process();
}
