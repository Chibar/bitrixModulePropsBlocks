<?php
namespace Chibar\PropsByBlocks;

use Bitrix\Main\Entity;
use Bitrix\Main\Type\DateTime;

/**
 * ORM таблица блоков свойств ИБ.
 */
class BlockTable extends Entity\DataManager
{
    public static function getTableName()
    {
        return 'b_iblock_prop_blocks';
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
            new Entity\StringField('NAME', [
                'required' => true,
                'validation' => function () {
                    return [
                        new Entity\Validator\Length(null, 255),
                    ];
                },
            ]),
            new Entity\StringField('CODE', [
                'required' => false,
                'validation' => function () {
                    return [
                        new Entity\Validator\Length(null, 100),
                    ];
                },
            ]),
            new Entity\IntegerField('SORT', [
                'default_value' => 500,
            ]),
            new Entity\DatetimeField('DATE_CREATE', [
                'default_value' => function () {
                    return new DateTime();
                },
            ]),
            new Entity\DatetimeField('DATE_UPDATE', [
                'default_value' => function () {
                    return new DateTime();
                },
            ]),
        ];
    }
}
