<?php
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

if (!defined('CHIBAR_PROPSBYBLOCKS_MODULE_ID')) {
    define('CHIBAR_PROPSBYBLOCKS_MODULE_ID', 'chibar.propsbyblocks');
}

global $APPLICATION;
if ($APPLICATION->GetGroupRight(CHIBAR_PROPSBYBLOCKS_MODULE_ID) < 'R') {
    return [];
}

return [
    [
        'parent_menu' => 'global_menu_settings',
        'section' => 'chibar_propsbyblocks',
        'sort' => 150,
        'text' => Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MENU_TEXT'),
        'title' => Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MENU_TITLE'),
        'url' => 'chibar_propsbyblocks_admin.php?lang=' . LANGUAGE_ID,
        'icon' => 'fileman_menu_icon',
        'page_icon' => 'fileman_menu_icon',
        'items_id' => 'menu_chibar_propsbyblocks',
    ],
];
