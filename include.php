<?php
use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses(
    'chibar.propsbyblocks',
    [
        '\Chibar\PropsByBlocks\Manager' => 'lib/manager.php',
        '\Chibar\PropsByBlocks\BlockTable' => 'lib/blocktable.php',
        '\Chibar\PropsByBlocks\BlockPropertyTable' => 'lib/blockpropertytable.php',
        '\Chibar\PropsByBlocks\EventHandlers' => 'lib/eventhandlers.php',
    ]
);

if (!defined('CHIBAR_PROPSBYBLOCKS_MODULE_ID')) {
    define('CHIBAR_PROPSBYBLOCKS_MODULE_ID', 'chibar.propsbyblocks');
}
