<?php
use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\Loader;
use Bitrix\Main\Entity\Base;
use Chibar\PropsByBlocks\BlockTable;
use Chibar\PropsByBlocks\BlockPropertyTable;

Loc::loadMessages(__FILE__);

class chibar_propsbyblocks extends CModule
{
    public $MODULE_ID = 'chibar.propsbyblocks';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $MODULE_GROUP_RIGHTS = 'Y';

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'] ?? '0.1.0';
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'] ?? '2025-11-25';

        $this->MODULE_NAME = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MODULE_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PARTNER_URI');
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        Loader::includeModule($this->MODULE_ID);
        $this->InstallDB();
        $this->InstallEvents();
        $this->InstallFiles();
    }

    public function DoUninstall()
    {
        $this->UnInstallFiles();
        $this->UnInstallEvents();
        Loader::includeModule($this->MODULE_ID);
        $this->UnInstallDB();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function InstallDB()
    {
        $connection = Application::getConnection();
        $entities = [
            BlockTable::class,
            BlockPropertyTable::class,
        ];

        foreach ($entities as $entity) {
            /** @var Base $entity */
            $tableName = $entity::getEntity()->getDBTableName();
            if (!$connection->isTableExists($tableName)) {
                $entity::getEntity()->createDbTable();
            }
        }

        // Миграция: добавляем поле PROPERTY_CODE если его нет
        $this->migratePropertyCode();

        return true;
    }

    private function migratePropertyCode()
    {
        $connection = Application::getConnection();
        $tableName = BlockPropertyTable::getEntity()->getDBTableName();
        
        // Проверяем, есть ли поле PROPERTY_CODE
        $columns = $connection->getTableFields($tableName);
        if (!isset($columns['PROPERTY_CODE'])) {
            // Добавляем поле
            $connection->query("ALTER TABLE `{$tableName}` ADD COLUMN `PROPERTY_CODE` VARCHAR(50) NULL");
            
            // Заполняем существующие записи
            $connection->query("
                UPDATE `{$tableName}` bp 
                INNER JOIN `b_iblock_property` p ON bp.PROPERTY_ID = p.ID 
                SET bp.PROPERTY_CODE = p.CODE
            ");
        }
    }

    public function UnInstallDB()
    {
        $connection = Application::getConnection();
        $tables = [
            BlockPropertyTable::getEntity()->getDBTableName(),
            BlockTable::getEntity()->getDBTableName(),
        ];

        foreach ($tables as $tableName) {
            if ($connection->isTableExists($tableName)) {
                $connection->dropTable($tableName);
            }
        }

        return true;
    }

    public function InstallEvents()
    {
        RegisterModuleDependences(
            'iblock',
            'OnIBlockDelete',
            $this->MODULE_ID,
            \Chibar\PropsByBlocks\EventHandlers::class,
            'onIblockDelete'
        );
        RegisterModuleDependences(
            'main',
            'OnAdminTabControlBegin',
            $this->MODULE_ID,
            \Chibar\PropsByBlocks\EventHandlers::class,
            'onAdminTabControlBegin'
        );
        return true;
    }

    public function UnInstallEvents()
    {
        UnRegisterModuleDependences(
            'iblock',
            'OnIBlockDelete',
            $this->MODULE_ID,
            \Chibar\PropsByBlocks\EventHandlers::class,
            'onIblockDelete'
        );
        UnRegisterModuleDependences(
            'main',
            'OnAdminTabControlBegin',
            $this->MODULE_ID,
            \Chibar\PropsByBlocks\EventHandlers::class,
            'onAdminTabControlBegin'
        );
        return true;
    }

    public function InstallFiles()
    {
        CopyDirFiles(
            __DIR__ . '/admin',
            Application::getDocumentRoot() . '/bitrix/admin',
            true,
            true
        );
        return true;
    }

    public function UnInstallFiles()
    {
        $adminDir = Application::getDocumentRoot() . '/bitrix/admin';
        $files = [
            '/chibar_propsbyblocks_admin.php',
            '/chibar_propsbyblocks_menu.php',
        ];
        foreach ($files as $file) {
            $path = $adminDir . $file;
            if (file_exists($path)) {
                @unlink($path);
            }
        }
        return true;
    }
}
