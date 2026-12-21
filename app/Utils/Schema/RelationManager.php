<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema;

use App\Utils\Schema\Traits\RelationDetectorTrait;
use App\Utils\Schema\Traits\RelationStorageTrait;
use flight\database\SimplePdo;

class RelationManager
{
    use RelationStorageTrait;
    use RelationDetectorTrait;

    /** @var array<string, array<string, array>>|null */
    protected ?array $relationsMap = null;

    /** @var array<string, array<int|string, string>> */
    private array $optionsCache = [];

    /** @var array<string, array<string, array>>|null */
    protected ?array $implicitRelationsMap = null;

    public function __construct(
        protected readonly SimplePdo $db,
        protected readonly string    $cacheDir,
        protected readonly bool      $generateJson = false,
        protected readonly array     $allowedTables = [],
        protected readonly bool      $autoSync = true,
    ) {
    }

    /**
     * Ленивая загрузка карт связей из кэша (или автосинхронизация при первом запуске)
     */
    protected function ensureLoaded(): void
    {
        if ( $this->relationsMap !== null && $this->implicitRelationsMap !== null ) {
            return;
        }

        $strictFile   = $this->getStrictPhpPath();
        $implicitFile = $this->getImplicitPhpPath();

        if ( ( !is_file( $strictFile ) || !is_file( $implicitFile ) ) && $this->autoSync ) {
            $this->syncAll( preserveCustom: true );

            return;
        }

        $this->relationsMap         = $this->loadFromCache( $strictFile ) ?? [];
        $this->implicitRelationsMap = $this->loadFromCache( $implicitFile ) ?? [];
    }

    /**
     * Получить объединённую карту всех связей по всем таблицам
     *
     * @return array<string, array<string, array>>
     */
    public function all(): array
    {
        $this->ensureLoaded();

        $merged = $this->relationsMap ?? [];

        foreach ( $this->implicitRelationsMap ?? [] as $table => $rels ) {
            foreach ( $rels as $relName => $relCfg ) {
                if ( !isset( $merged[$table][$relName] ) ) {
                    $merged[$table][$relName] = $relCfg;
                }
            }
        }

        return $merged;
    }

    /**
     * Получить все связи для конкретной таблицы
     *
     * @return array<string, array>
     */
    public function forTable( string $tableName ): array
    {
        return $this->all()[$tableName] ?? [];
    }

    /**
     * Получить конфигурацию конкретной связи по имени
     */
    public function get(
        string $tableName,
        string $relationName
    ): ?array {
        return $this->forTable( $tableName )[$relationName] ?? null;
    }

    /**
     * Проверить, есть ли у таблицы хотя бы одна связь
     */
    public function hasRelations( string $tableName ): bool
    {
        return !empty( $this->forTable( $tableName ) );
    }

    /**
     * Найти связь belongsTo по имени колонки внешнего ключа (например, 'seller_id')
     */
    public function findByForeignKey(
        string $tableName,
        string $foreignKey
    ): ?array {
        foreach ( $this->forTable( $tableName ) as $rel ) {
            if ( ( $rel['type'] ?? '' ) === 'belongsTo' && ( $rel['foreign_key'] ?? '' ) === $foreignKey ) {
                return $rel;
            }
        }

        return null;
    }

    /**
     * Собрать жёсткие FK (relations_map.php) и неявные *_id (relations_id.php)
     */
    public function syncAll( bool $preserveCustom = true ): array
    {
        $this->ensureCacheDir();

        $dbColumnsMap = $this->fetchAllDbColumnsMap();

        // 1. Жёсткие связи (FOREIGN KEY -> relations_map.php)
        $existingStrict = $preserveCustom ? ( $this->loadFromCache( $this->getStrictPhpPath() ) ?? [] ) : [];
        $autoStrict     = $this->detectStrictDbRelations( $dbColumnsMap );
        $mergedStrict   = $this->mergeRelationsBySignature( $autoStrict, $existingStrict, $preserveCustom, keepManual: false );

        if ( !empty( $this->allowedTables ) ) {
            $mergedStrict = array_intersect_key( $mergedStrict, array_flip( $this->allowedTables ) );
        }

        $this->relationsMap = $mergedStrict;
        $this->saveRelationToCache( $this->relationsMap, 'relations_map', 'Strict database relations (FOREIGN KEY)' );

        // 2. Неявные связи (*_id без FK + ручные -> relations_id.php)
        $existingImplicit = $preserveCustom ? ( $this->loadFromCache( $this->getImplicitPhpPath() ) ?? [] ) : [];
        $autoImplicit     = $this->detectImplicitIdRelations( $dbColumnsMap, $this->relationsMap );
        $mergedImplicit   = $this->mergeRelationsBySignature( $autoImplicit, $existingImplicit, $preserveCustom, keepManual: true );

        if ( !empty( $this->allowedTables ) ) {
            $mergedImplicit = array_intersect_key( $mergedImplicit, array_flip( $this->allowedTables ) );
        }

        $this->implicitRelationsMap = $mergedImplicit;
        $this->saveRelationToCache( $this->implicitRelationsMap, 'relations_id', 'Implicit database relations (*_id convention)' );

        return $this->all();
    }

    /**
     * Загружает и кэширует опции [owner_key => display_field] для связанной таблицы.
     *
     * @param array<string, mixed> $relationMeta
     * @return array<int|string, string>
     */
    public function getOptionsForRelation( array $relationMeta ): array
    {
        $targetTable  = (string) ( $relationMeta['table'] ?? '' );
        $ownerKey     = (string) ( $relationMeta['owner_key'] ?? 'id' );
        $displayField = (string) ( $relationMeta['display_field'] ?? $ownerKey );

        if ( $targetTable === '' ) {
            return [];
        }

        $cacheKey = "{$targetTable}:{$ownerKey}:{$displayField}";
        if ( isset( $this->optionsCache[$cacheKey] ) ) {
            return $this->optionsCache[$cacheKey];
        }

        $rows = $this->db->fetchAll(
            "SELECT `{$ownerKey}` AS opt_val, `{$displayField}` AS opt_label
             FROM `{$targetTable}`
             ORDER BY `{$displayField}` ASC"
        );

        $options = [];
        foreach ( $rows as $row ) {
            $val           = $row['opt_val'];
            $options[$val] = (string) ( $row['opt_label'] ?? "#{$val}" );
        }

        $this->optionsCache[$cacheKey] = $options;

        return $options;
    }

}
