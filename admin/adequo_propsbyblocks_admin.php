<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Bitrix\Main\Application;
use Bitrix\Main\Context;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;
use Chibar\PropsByBlocks\BlockTable;
use Chibar\PropsByBlocks\BlockPropertyTable;
use Chibar\PropsByBlocks\Manager;

Loc::loadMessages(__FILE__);

$moduleId = 'chibar.propsbyblocks';
Loader::includeModule($moduleId);
Loader::includeModule('iblock');

$POST_RIGHT = $APPLICATION->GetGroupRight($moduleId);
if ($POST_RIGHT < 'R') {
    $APPLICATION->AuthForm(Loc::getMessage('CHIBAR_PROPSBYBLOCKS_ACCESS_DENIED'));
}

$request = Context::getCurrent()->getRequest();
$iblockId = (int)$request->get('IBLOCK_ID');
$errors = [];
$messages = [];

$iblockPermission = $iblockId > 0 ? \CIBlock::GetPermission($iblockId) : 'X';
$canEdit = ($POST_RIGHT >= 'W' && $iblockPermission >= 'W');

// Handle actions
if ($request->isPost() && check_bitrix_sessid() && $canEdit) {
    $action = $request->getPost('action');

    if ($action === 'save_block') {
        $blockId = (int)$request->getPost('BLOCK_ID');
        $name = trim((string)$request->getPost('BLOCK_NAME'));
        $code = trim((string)$request->getPost('BLOCK_CODE'));
        $sort = (int)$request->getPost('BLOCK_SORT');

        if ($iblockId <= 0) {
            $errors[] = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_ERR_SELECT_IBLOCK');
        } elseif ($name === '') {
            $errors[] = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_ERR_NAME_REQUIRED');
        } else {
            $fields = [
                'IBLOCK_ID' => $iblockId,
                'NAME' => $name,
                'CODE' => $code,
                'SORT' => $sort > 0 ? $sort : 500,
            ];

            if ($blockId > 0) {
                $result = BlockTable::update($blockId, $fields);
                $result->isSuccess() ? $messages[] = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MSG_BLOCK_UPDATED') : $errors = array_merge($errors, $result->getErrorMessages());
            } else {
                $result = BlockTable::add($fields);
                $result->isSuccess() ? $messages[] = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MSG_BLOCK_ADDED') : $errors = array_merge($errors, $result->getErrorMessages());
            }

            if (empty($errors)) {
                Manager::clearCache($iblockId);
            }
        }
    } elseif ($action === 'delete_block') {
        $blockId = (int)$request->getPost('BLOCK_ID');
        if ($blockId > 0) {
            $conn = Application::getConnection();
            $conn->queryExecute('DELETE FROM b_iblock_prop_blocks_map WHERE IBLOCK_ID=' . (int)$iblockId . ' AND BLOCK_ID=' . $blockId);
            BlockTable::delete($blockId);
            Manager::clearCache($iblockId);
            $messages[] = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MSG_BLOCK_DELETED');
        }
    } elseif ($action === 'save_props' && $iblockId > 0) {
        $propBlocks = (array)$request->getPost('PROPERTY_BLOCK');
        $propSort = (array)$request->getPost('PROPERTY_SORT');

        // current map keyed by PROPERTY_ID
        $current = [];
        $resMap = BlockPropertyTable::getList([
            'filter' => ['=IBLOCK_ID' => $iblockId],
        ]);
        while ($row = $resMap->fetch()) {
            $current[(int)$row['PROPERTY_ID']] = $row;
        }

        // Получаем коды свойств для новых записей
        $propertyCodesMap = [];
        if (!empty($propBlocks)) {
            $propertyIds = array_map('intval', array_keys($propBlocks));
            $propRes = \Bitrix\Iblock\PropertyTable::getList([
                'filter' => [
                    '=IBLOCK_ID' => $iblockId,
                    '@ID' => $propertyIds
                ],
                'select' => ['ID', 'CODE']
            ]);
            while ($prop = $propRes->fetch()) {
                $propertyCodesMap[(int)$prop['ID']] = $prop['CODE'];
            }
        }

        foreach ($propBlocks as $propertyId => $blockIdValue) {
            $propertyId = (int)$propertyId;
            $blockIdValue = (int)$blockIdValue;
            $sort = isset($propSort[$propertyId]) ? (int)$propSort[$propertyId] : 500;

            if ($propertyId <= 0) {
                continue;
            }

            if ($blockIdValue > 0) {
                if (isset($current[$propertyId])) {
                    BlockPropertyTable::update($current[$propertyId]['ID'], [
                        'BLOCK_ID' => $blockIdValue,
                        'SORT' => $sort > 0 ? $sort : 500,
                    ]);
                } else {
                    BlockPropertyTable::add([
                        'IBLOCK_ID' => $iblockId,
                        'BLOCK_ID' => $blockIdValue,
                        'PROPERTY_ID' => $propertyId,
                        'PROPERTY_CODE' => $propertyCodesMap[$propertyId] ?? '',
                        'SORT' => $sort > 0 ? $sort : 500,
                    ]);
                }
            } elseif (isset($current[$propertyId])) {
                BlockPropertyTable::delete($current[$propertyId]['ID']);
            }
        }

        Manager::clearCache($iblockId);
        $messages[] = Loc::getMessage('CHIBAR_PROPSBYBLOCKS_MSG_PROPS_SAVED');
    }
}

$APPLICATION->SetTitle(Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PAGE_TITLE'));

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

// Iblock list
$iblockList = [];
$iblockResult = \Bitrix\Iblock\IblockTable::getList([
    'filter' => ['=ACTIVE' => 'Y'],
    'order' => ['NAME' => 'ASC'],
    'select' => ['ID', 'NAME']
]);
while ($ib = $iblockResult->fetch()) {
    $iblockList[] = $ib;
}

// Data for selected iblock
$blocks = [];
$propertyMap = [];
if ($iblockId > 0) {
    $blocks = Manager::getBlocksByIblock($iblockId);

    $mapRes = BlockPropertyTable::getList([
        'filter' => ['=IBLOCK_ID' => $iblockId],
        'order' => ['BLOCK_ID' => 'ASC', 'SORT' => 'ASC', 'PROPERTY_ID' => 'ASC'],
    ]);
    while ($row = $mapRes->fetch()) {
        $propertyMap[(int)$row['PROPERTY_ID']] = $row;
    }
}

// Messages
foreach ($messages as $msg) {
    \CAdminMessage::ShowMessage(['MESSAGE' => $msg, 'TYPE' => 'OK']);
}
foreach ($errors as $err) {
    \CAdminMessage::ShowMessage(['MESSAGE' => $err, 'TYPE' => 'ERROR']);
}
?>

<form method="get" action="<?= $APPLICATION->GetCurPage(); ?>">
    <?= bitrix_sessid_post(); ?>
    <div class="adm-filter-block">
        <div class="adm-filter-content">
            <table>
                <tr>
                    <td><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_LABEL_IBLOCK'); ?>:</td>
                    <td>
                        <select name="IBLOCK_ID" onchange="this.form.submit();">
                            <option value="0"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_SELECT_IBLOCK'); ?></option>
                            <?php foreach ($iblockList as $ib): ?>
                                <option value="<?= (int)$ib['ID']; ?>" <?= ($iblockId === (int)$ib['ID']) ? 'selected' : ''; ?>>
                                    [<?= (int)$ib['ID']; ?>] <?= htmlspecialcharsbx($ib['NAME']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</form>

<?php if ($iblockId > 0): ?>
    <?php if ($canEdit): ?>
        <h3><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_SECTION_BLOCKS'); ?></h3>
        <form method="post" action="<?= $APPLICATION->GetCurPageParam('', ['action']); ?>">
            <?= bitrix_sessid_post(); ?>
            <input type="hidden" name="IBLOCK_ID" value="<?= $iblockId; ?>">
            <input type="hidden" name="action" value="save_block">
            <table class="adm-detail-content-table edit-table">
                <tr>
                    <td width="30%"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_NAME'); ?>:</td>
                    <td><input type="text" name="BLOCK_NAME" value="" size="40"></td>
                </tr>
                <tr>
                    <td><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_CODE'); ?>:</td>
                    <td><input type="text" name="BLOCK_CODE" value="" size="30"></td>
                </tr>
                <tr>
                    <td><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_SORT'); ?>:</td>
                    <td><input type="text" name="BLOCK_SORT" value="500" size="10"></td>
                </tr>
            </table>
            <input type="submit" class="adm-btn-save" value="<?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BTN_ADD'); ?>">
        </form>

        <?php if (!empty($blocks)): ?>
            <br>
            <table class="adm-list-table">
                <thead>
                <tr class="adm-list-table-header">
                    <td class="adm-list-table-cell">ID</td>
                    <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_NAME'); ?></td>
                    <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_CODE'); ?></td>
                    <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_SORT'); ?></td>
                    <td class="adm-list-table-cell"></td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($blocks as $block): ?>
                    <?php $formId = 'block_form_' . (int)$block['ID']; ?>
                    <tr class="adm-list-table-row">
                        <td class="adm-list-table-cell"><?= (int)$block['ID']; ?></td>
                        <td class="adm-list-table-cell">
                            <input type="text" name="BLOCK_NAME" form="<?= $formId; ?>" value="<?= htmlspecialcharsbx($block['NAME']); ?>" size="25">
                        </td>
                        <td class="adm-list-table-cell">
                            <input type="text" name="BLOCK_CODE" form="<?= $formId; ?>" value="<?= htmlspecialcharsbx($block['CODE']); ?>" size="18">
                        </td>
                        <td class="adm-list-table-cell">
                            <input type="text" name="BLOCK_SORT" form="<?= $formId; ?>" value="<?= (int)$block['SORT']; ?>" size="6">
                        </td>
                        <td class="adm-list-table-cell">
                            <form id="<?= $formId; ?>" method="post" action="<?= $APPLICATION->GetCurPageParam('', ['action']); ?>" style="display:inline-block; margin:0;">
                                <?= bitrix_sessid_post(); ?>
                                <input type="hidden" name="IBLOCK_ID" value="<?= $iblockId; ?>">
                                <input type="hidden" name="BLOCK_ID" value="<?= (int)$block['ID']; ?>">
                                <input type="hidden" name="action" value="save_block">
                                <input type="submit" class="adm-btn" value="<?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BTN_SAVE'); ?>">
                            </form>
                            <form style="display:inline-block; margin:0;" method="post" action="<?= $APPLICATION->GetCurPageParam('', ['action']); ?>" onsubmit="return confirm('<?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_CONFIRM_DELETE'); ?>');">
                                <?= bitrix_sessid_post(); ?>
                                <input type="hidden" name="IBLOCK_ID" value="<?= $iblockId; ?>">
                                <input type="hidden" name="BLOCK_ID" value="<?= (int)$block['ID']; ?>">
                                <input type="hidden" name="action" value="delete_block">
                                <input type="submit" class="adm-btn-delete" value="<?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BTN_DELETE'); ?>">
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php else: ?>
        <div class="adm-info-message"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_NO_EDIT_RIGHTS'); ?></div>
    <?php endif; ?>

    <br>
    <h3><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_SECTION_PROPS'); ?></h3>
    <form method="post" action="<?= $APPLICATION->GetCurPageParam('', ['action']); ?>">
        <?= bitrix_sessid_post(); ?>
        <input type="hidden" name="IBLOCK_ID" value="<?= $iblockId; ?>">
        <input type="hidden" name="action" value="save_props">
        <table class="adm-list-table">
            <thead>
            <tr class="adm-list-table-header">
                <td class="adm-list-table-cell">ID</td>
                <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PROP_CODE'); ?></td>
                <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PROP_NAME'); ?></td>
                <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PROP_TYPE'); ?></td>
                <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PROP_BLOCK'); ?></td>
                <td class="adm-list-table-cell"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_PROP_SORT'); ?></td>
            </tr>
            </thead>
            <tbody>
            <?php
            if ($iblockId > 0) {
                $propRes = \Bitrix\Iblock\PropertyTable::getList([
                    'filter' => ['=IBLOCK_ID' => $iblockId],
                    'order' => ['SORT' => 'ASC', 'NAME' => 'ASC'],
                    'select' => ['ID', 'CODE', 'NAME', 'PROPERTY_TYPE', 'SORT']
                ]);
                while ($prop = $propRes->fetch()):
                    $propId = (int)$prop['ID'];
                    $assigned = $propertyMap[$propId] ?? null;
                    $assignedBlockId = $assigned ? (int)$assigned['BLOCK_ID'] : 0;
                    $assignedSort = $assigned ? (int)$assigned['SORT'] : (int)$prop['SORT'];
                    ?>
                    <tr class="adm-list-table-row">
                        <td class="adm-list-table-cell"><?= $propId; ?></td>
                        <td class="adm-list-table-cell"><?= htmlspecialcharsbx($prop['CODE']); ?></td>
                        <td class="adm-list-table-cell"><?= htmlspecialcharsbx($prop['NAME']); ?></td>
                        <td class="adm-list-table-cell"><?= htmlspecialcharsbx($prop['PROPERTY_TYPE']); ?></td>
                        <td class="adm-list-table-cell">
                            <select name="PROPERTY_BLOCK[<?= $propId; ?>]" <?= $canEdit ? '' : 'disabled'; ?>>
                                <option value="0"><?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BLOCK_NONE'); ?></option>
                                <?php foreach ($blocks as $block): ?>
                                    <option value="<?= (int)$block['ID']; ?>" <?= ($assignedBlockId === (int)$block['ID']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialcharsbx($block['NAME']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="adm-list-table-cell">
                            <input type="text" name="PROPERTY_SORT[<?= $propId; ?>]" value="<?= $assignedSort; ?>" size="6" <?= $canEdit ? '' : 'disabled'; ?>>
                        </td>
                    </tr>
                <?php endwhile;
            }
            ?>
            </tbody>
        </table>
        <?php if ($canEdit): ?>
            <br>
            <input type="submit" class="adm-btn-save" value="<?= Loc::getMessage('CHIBAR_PROPSBYBLOCKS_BTN_SAVE_PROPS'); ?>">
        <?php endif; ?>
    </form>
<?php endif; ?>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
