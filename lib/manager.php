<?php
namespace Chibar\PropsByBlocks;

use Bitrix\Main\Loader;
use Bitrix\Main\SystemException;
use Bitrix\Main\Data\Cache;
use Chibar\PropsByBlocks\BlockTable;
use Chibar\PropsByBlocks\BlockPropertyTable;

/**
 * Public API facade for props-by-blocks module.
 * Methods return plain arrays; ORM hydration/formatting to be added with storage implementation.
 */
class Manager
{
    protected const CACHE_TTL = 3600;
    protected const CACHE_DIR = '/chibar_propsbyblocks/';

    /**
     * Returns list of blocks for given iblock.
     */
    public static function getBlocksByIblock(int $iblockId): array
    {
        self::ensureDeps();
        $iblockId = (int)$iblockId;
        if ($iblockId <= 0) {
            return [];
        }

        return self::cacheFetch('blocks', $iblockId, function () use ($iblockId) {
            $blocks = [];
            $res = BlockTable::getList([
                'filter' => ['=IBLOCK_ID' => $iblockId],
                'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
            ]);
            while ($row = $res->fetch()) {
                $blocks[] = $row;
            }
            return $blocks;
        });
    }

    /**
     * Returns full structure: blocks with nested properties ordered by SORT.
     */
    public static function getStructure(int $iblockId): array
    {
        self::ensureDeps();
        $iblockId = (int)$iblockId;
        if ($iblockId <= 0) {
            return [
                'blocks' => [],
                'properties' => [],
            ];
        }

        $blocks = self::getBlocksByIblock($iblockId);
        $propsMap = self::cacheFetch('structure_props', $iblockId, function () use ($iblockId) {
            return self::getPropertiesMapIndexed($iblockId);
        });

        return [
            'blocks' => $blocks,
            'properties' => $propsMap,
        ];
    }

    /**
     * Returns properties for a concrete block within iblock.
     */
    public static function getPropertiesByBlock(int $iblockId, int $blockId): array
    {
        self::ensureDeps();
        $iblockId = (int)$iblockId;
        $blockId = (int)$blockId;
        if ($iblockId <= 0 || $blockId <= 0) {
            return [];
        }

        return self::cacheFetch('block_props_' . $blockId, $iblockId, function () use ($iblockId, $blockId) {
            $result = [];
            $res = BlockPropertyTable::getList([
                'filter' => [
                    '=IBLOCK_ID' => $iblockId,
                    '=BLOCK_ID' => $blockId,
                ],
                'order' => ['SORT' => 'ASC', 'PROPERTY_ID' => 'ASC', 'ID' => 'ASC'],
            ]);
            while ($row = $res->fetch()) {
                $result[] = $row;
            }
            return $result;
        });
    }

    /**
     * Helper to ensure required modules are loaded.
     */
    protected static function ensureDeps(): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new SystemException('Module iblock is required');
        }
        if (!Loader::includeModule('chibar.propsbyblocks')) {
            throw new SystemException('Module chibar.propsbyblocks is not loaded');
        }
    }

    /**
     * Returns properties map indexed by BLOCK_ID.
     */
    protected static function getPropertiesMapIndexed(int $iblockId): array
    {
        $map = [];
        $res = BlockPropertyTable::getList([
            'filter' => ['=IBLOCK_ID' => $iblockId],
            'order' => ['BLOCK_ID' => 'ASC', 'SORT' => 'ASC', 'PROPERTY_ID' => 'ASC', 'ID' => 'ASC'],
        ]);
        while ($row = $res->fetch()) {
            $blockId = (int)$row['BLOCK_ID'];
            if (!isset($map[$blockId])) {
                $map[$blockId] = [];
            }
            $map[$blockId][] = $row;
        }

        return $map;
    }

    /**
     * Clear cache for specific iblock or all.
     */
    public static function clearCache(int $iblockId = 0): void
    {
        $cache = Cache::createInstance();
        if ($iblockId > 0) {
            $cache->cleanDir(self::CACHE_DIR . $iblockId);
        } else {
            $cache->cleanDir(self::CACHE_DIR);
        }
    }

    /**
     * Cache wrapper.
     */
    protected static function cacheFetch(string $key, int $iblockId, callable $callback): array
    {
        $cache = Cache::createInstance();
        $cacheId = $key . '_' . $iblockId;
        $cacheDir = self::CACHE_DIR . $iblockId;

        if ($cache->initCache(self::CACHE_TTL, $cacheId, $cacheDir)) {
            $vars = $cache->getVars();
            return is_array($vars) ? $vars : [];
        }

        if ($cache->startDataCache()) {
            $data = $callback();
            $cache->endDataCache($data);
            return $data;
        }

        return $callback();
    }
}
