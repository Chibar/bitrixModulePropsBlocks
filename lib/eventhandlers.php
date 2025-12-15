<?php
namespace Chibar\PropsByBlocks;

use Bitrix\Main\Application;
use Bitrix\Main\Context;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;

/**
 * Event handlers for module.
 */
class EventHandlers
{
    /**
     * Cleanup blocks and links on iblock deletion.
     *
     * @param int $iblockId
     */
    public static function onIblockDelete($iblockId): void
    {
        $iblockId = (int)$iblockId;
        if ($iblockId <= 0) {
            return;
        }

        $connection = Application::getConnection();
        // Сначала удаляем связи свойств с блоками, затем сами блоки.
        $connection->queryExecute('DELETE FROM b_iblock_prop_blocks_map WHERE IBLOCK_ID = ' . $iblockId);
        $connection->queryExecute('DELETE FROM b_iblock_prop_blocks WHERE IBLOCK_ID = ' . $iblockId);
    }

    /**
     * Adds visual tab to iblock element edit form showing grouped properties.
     * Non-destructive: не перемещает реальные поля, только отображает структуру.
     *
     * @param \CAdminTabControl $form
     */
    public static function onAdminTabControlBegin(&$form): void
    {
        // Интеграция отключена по умолчанию. Снять комментарий в install/index.php для активации.
        global $APPLICATION;
        if (!is_object($form) || !property_exists($form, 'tabs')) {
            return;
        }

        $currentPage = (string)$APPLICATION->GetCurPage();
        if (mb_strpos($currentPage, 'iblock_element_edit.php') === false) {
            return;
        }

        if (!Loader::includeModule('chibar.propsbyblocks') || !Loader::includeModule('iblock')) {
            return;
        }

        Loc::loadMessages(__FILE__);
        $request = Context::getCurrent()->getRequest();
        $iblockId = (int)$request->get('IBLOCK_ID');
        if ($iblockId <= 0) {
            return;
        }

        $structure = Manager::getStructure($iblockId);
        $blocks = $structure['blocks'] ?? [];
        $map = $structure['properties'] ?? [];
        if (empty($blocks) && empty($map)) {
            return;
        }

        // Fetch property meta to show names/codes/types.
        $propsMeta = [];
        $propRes = \CIBlockProperty::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId]
        );
        while ($prop = $propRes->Fetch()) {
            $propsMeta[(int)$prop['ID']] = $prop;
        }

        // Very minimal markup to avoid affecting admin layout.
        $htmlParts = [];

        foreach ($blocks as $block) {
            $blockId = (int)$block['ID'];
            $blockProps = $map[$blockId] ?? [];
            if (empty($blockProps)) {
                continue;
            }
            $items = [];
            foreach ($blockProps as $propLink) {
                $propId = (int)$propLink['PROPERTY_ID'];
                if (!isset($propsMeta[$propId])) {
                    continue;
                }
                $meta = $propsMeta[$propId];
                $items[] = '[' . (int)$meta['ID'] . '] ' . htmlspecialcharsbx($meta['CODE']) . ' — ' . htmlspecialcharsbx($meta['NAME']);
            }
            if (!empty($items)) {
                $htmlParts[] = '<div style="margin-bottom:10px;"><strong>' . htmlspecialcharsbx($block['NAME']) . '</strong><ul><li>' . implode('</li><li>', $items) . '</li></ul></div>';
            }
        }

        // Unassigned properties
        $assignedIds = [];
        foreach ($map as $list) {
            foreach ($list as $row) {
                $assignedIds[(int)$row['PROPERTY_ID']] = true;
            }
        }
        $unassigned = array_diff_key($propsMeta, $assignedIds);
        if (!empty($unassigned)) {
            $items = [];
            foreach ($unassigned as $meta) {
                $items[] = '[' . (int)$meta['ID'] . '] ' . htmlspecialcharsbx($meta['CODE']) . ' — ' . htmlspecialcharsbx($meta['NAME']);
            }
            $htmlParts[] = '<div style="margin-bottom:10px;"><strong>' . Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_NONE') . '</strong><ul><li>' . implode('</li><li>', $items) . '</li></ul></div>';
        }

        if (empty($htmlParts)) {
            $htmlParts[] = '<div class="adm-info-message-wrap"><div class="adm-info-message">' . Loc::getMessage('CHIBAR_PROPSBYBLOCKS_NO_DATA') . '</div></div>';
        }

        $html = '<div class="chibar-propsbyblocks-tab" style="padding:10px;">' . implode('', $htmlParts) . '</div>';

        $form->tabs[] = [
            'DIV' => 'chibar_propsbyblocks',
            'TAB' => Loc::getMessage('CHIBAR_PROPSBYBLOCKS_TAB_TITLE'),
            'TITLE' => Loc::getMessage('CHIBAR_PROPSBYBLOCKS_TAB_TITLE'),
            'ICON' => 'iblock_menu_icon',
            'CONTENT' => $html,
        ];
    }
}
