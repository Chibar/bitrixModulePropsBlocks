<?php
namespace Chibar\PropsByBlocks;

use Bitrix\Main\Entity;

/**
 * ORM таблица связей блок–свойство.
 */
class BlockPropertyTable extends Entity\DataManager
{
    public static function getTableName()
    {
        return 'b_iblock_prop_blocks_map';
    }

    public static function getMap()
    {
        return [
            new Entity\IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
            ]),
            new Entity\IntegerField('IBLOCK_ID', [
                'required' => true,
            ]),
            new Entity\IntegerField('BLOCK_ID', [
                'required' => true,
            ]),
            new Entity\IntegerField('PROPERTY_ID', [
                'required' => true,
            ]),
            new Entity\StringField('PROPERTY_CODE', [
                'size' => 50,
            ]),
            new Entity\IntegerField('SORT', [
                'default_value' => 500,
            ]),
        ];
    }
}
