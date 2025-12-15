<?php
$moduleId = 'chibar.propsbyblocks';
$moduleDir = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/' . $moduleId;
if (!file_exists($moduleDir . '/admin/chibar_propsbyblocks_admin.php')) {
    $moduleDir = $_SERVER['DOCUMENT_ROOT'] . '/local/modules/' . $moduleId;
}
require $moduleDir . '/admin/chibar_propsbyblocks_admin.php';
