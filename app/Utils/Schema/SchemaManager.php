<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema;

use flight\database\SimplePdo;
use RuntimeException;
use Throwable;

class SchemaManager
{
    /** @var array<string, TableSchema> Коллекция загруженных схем в памяти */
    private array $schemas = [];

    private string $cacheDir;

    /**
     * @param SimplePdo $db Экземпляр подключения к БД
     * @param string|null $cacheDir Путь к папке кэша схем
     * @param bool $generateJson Генерировать ли дубликат схемы в JSON
     * @param array<string> $allowedTables Белый список таблиц (если пустой — сканируются все таблицы БД)
     * @param bool $autoSync Автоматически загружать/синхронизировать схемы при создании объекта
     */

    public function __construct(
        private readonly SimplePdo       $db,
        private readonly RelationManager $relationManager,
        ?string                          $cacheDir = null,
        private readonly bool            $generateJson = false,
        private readonly array           $allowedTables = [],
        bool                             $autoSync = true,
    ) {
        $this->cacheDir = rtrim(
            $cacheDir ?? ( CONFIG_DIR . DIRECTORY_SEPARATOR . 'Schema' ),
            DIRECTORY_SEPARATOR
        );

        if ( $autoSync ) {
            $this->syncAllTables( forceRefresh: false );
        }
    }

    /**
     * Получить схему таблицы (из памяти -> из кэша -> из БД)
     */
    public function get(
        string $tableName,
        string $primaryKey = 'id',
        array  $relations = []
    ): TableSchema {
        if ( !empty( $this->allowedTables ) && !in_array( $tableName, $this->allowedTables, true ) ) {
            throw new RuntimeException( "Access to table schema '{$tableName}' is not in the allowed list." );
        }

        if ( isset( $this->schemas[$tableName] ) ) {
            return $this->schemas[$tableName];
        }

        $schema = $this->loadFromCache( $tableName );

        if ( $schema === null ) {
            $schema = $this->syncTable( $tableName, $primaryKey, $relations, preserveCustom: true );
        } elseif ( !empty( $relations ) ) {
            $schema->relations = array_merge( $schema->relations, $relations );
        }

        $this->schemas[$tableName] = $schema;

        return $schema;
    }

    /**
     * Синхронизировать конкретную таблицу с БД и сохранить в кэш
     *
     * @param bool $preserveCustom Сохранять ли ручные правки (displayed_fields, filter_fields и др.) из существующего файла
     */

    public function syncTable(
        string $tableName,
        string $primaryKey = 'id',
        array  $relations = [],
        bool   $preserveCustom = true
    ): TableSchema {
        if ( !empty( $this->allowedTables ) && !in_array( $tableName, $this->allowedTables, true ) ) {
            throw new RuntimeException( "Table '{$tableName}' is not allowed for schema sync." );
        }

        $this->ensureCacheDir();

        if ( !preg_match( '/^[a-zA-Z0-9_]+$/', $tableName ) ) {
            throw new RuntimeException( "Invalid table name: {$tableName}" );
        }

        // Читаем старую схему до запроса к БД, чтобы сохранить ручные правки
        $existingSchema = $preserveCustom ? $this->loadFromCache( $tableName ) : null;

// Внутри SchemaManager::syncTable():
        $columns = $this->db->fetchAll( "SHOW FULL COLUMNS FROM `{$tableName}`" );

        if ( empty( $columns ) ) {
            throw new RuntimeException( "Table '{$tableName}' not found or has no columns." );
        }

        $fields          = [];
        $fieldTypes      = [];
        $sqlTypes        = [];
        $comments        = [];
        $labels          = [];
        $hints           = [];
        $defaults        = [];
        $dbNotNullFields = [];
        $detectedPk      = $primaryKey;

        foreach ( $columns as $column ) {
            $fieldName = (string) $column['Field'];
            $typeRaw   = (string) $column['Type'];
            $isPri     = ( $column['Key'] ?? '' ) === 'PRI';
            $isAutoInc = str_contains( strtolower( (string) ( $column['Extra'] ?? '' ) ), 'auto_increment' );

            if ( $isPri ) {
                $detectedPk = $fieldName;
            }

            $fields[]               = $fieldName;
            $sqlTypes[$fieldName]   = $typeRaw;
            $fieldTypes[$fieldName] = $this->detectPhpType( $typeRaw );

            $comment = trim( (string) ( $column['Comment'] ?? '' ) );
            if ( $comment !== '' ) {
                $comments[$fieldName] = $comment;
            }

            $defaultVal           = $column['Default'] ?? null;
            $defaults[$fieldName] = $defaultVal;

            // Поле обязательно в форме, если NOT NULL, нет DEFAULT и не auto_increment
            if ( ( $column['Null'] ?? 'YES' ) === 'NO' && $defaultVal === null && !$isAutoInc && !$isPri ) {
                $dbNotNullFields[] = $fieldName;
            }
        }
// Сразу после закрывающей скобки } цикла foreach ($columns as $column):
        foreach ( $fields as $fieldName ) {
            $rawComment             = $comments[$fieldName] ?? '';
            [$autoLabel, $autoHint] = self::splitLabelAndHint( $rawComment, $fieldName );

            if ( $existingSchema !== null && !empty( $existingSchema->labels ) && array_key_exists( $fieldName, $existingSchema->labels ) ) {
                $labels[$fieldName] = $existingSchema->labels[$fieldName];
                $hints[$fieldName]  = $existingSchema->hints[$fieldName] ?? '';
            } else {
                $labels[$fieldName] = $autoLabel;
                $hints[$fieldName]  = $autoHint;
            }
        }

        // Если схема уже была на диске — сохраняем ручные галочки из визуализатора
        if ( $existingSchema !== null ) {
            $displayedFields = $this->filterExistingFields( $existingSchema->displayedFields, $fields );
            $filterFields    = $this->filterExistingFields( $existingSchema->filterFields, $fields );
            $searchFields    = $this->filterExistingFields( $existingSchema->searchFields, $fields );
            $sortFields      = $this->filterExistingFields( $existingSchema->sortFields, $fields );

            // Сохраняем ручные requiredFields + гарантируем наличие всех жёстких NOT NULL из БД
            $customRequired = $this->filterExistingFields( $existingSchema->requiredFields, $fields );
            $requiredFields = array_values( array_unique( array_merge( $dbNotNullFields, $customRequired ) ) );
        } else {
            // Первичное заполнение по правилам:
            $requiredFields = $dbNotNullFields;
            // 1. displayedFields — все поля
            $displayedFields = $fields;

// 2. filterFields — числовые поля (int, float) + ENUM
            $filterFields = array_values( array_filter(
                $fields,
                function ( string $field ) use ( $fieldTypes, $sqlTypes ): bool {
                    $phpType = $fieldTypes[$field] ?? '';
                    $sqlType = strtolower( $sqlTypes[$field] ?? '' );

                    return in_array( $phpType, ['int', 'float', 'bool'], true ) || str_starts_with( $sqlType, 'enum' );
                }
            ) );

// 3. searchFields — только текстовые поля (char, varchar, text), без дат и без ENUM
            $searchFields = array_values( array_filter(
                $fields,
                function ( string $field ) use ( $fieldTypes, $sqlTypes ): bool {
                    if ( ( $fieldTypes[$field] ?? '' ) !== 'string' ) {
                        return false;
                    }
                    $sqlType = strtolower( $sqlTypes[$field] ?? '' );

                    return str_contains( $sqlType, 'char' ) || str_contains( $sqlType, 'text' );
                }
            ) );

            // 4. sortFields — только поля 'sort_order' и 'id' (если они есть в таблице)
            $sortFields = array_values( array_intersect( $fields, ['id', 'sort_order'] ) );
        }

        $schema = new TableSchema(
            tableName: $tableName,
            primaryKey: $detectedPk,
            fields: $fields,
            displayedFields: $displayedFields,
            filterFields: $filterFields,
            searchFields: $searchFields,
            sortFields: $sortFields,
            requiredFields: $requiredFields,
            notNullFields: $dbNotNullFields,
            fieldTypes: $fieldTypes,
            sqlTypes: $sqlTypes,
            comments: $comments,
            labels: $labels,
            hints: $hints,
            defaults: $defaults,
            hasRelations: $this->relationManager->hasRelations( $tableName ),
        );

        $this->saveToCache( $schema );
        $this->schemas[$tableName] = $schema;

        return $schema;
    }

    /**
     * Синхронизировать все разрешённые таблицы (или всю БД, если белый список пуст)
     *
     * @param bool $forceRefresh Принудительно перечитать структуру из БД
     * @param bool $preserveCustom Сохранить ли ручные правки в списках полей при пересинхронизации
     * @return array<string, TableSchema>
     */
    public function syncAllTables(
        bool $forceRefresh = false,
        bool $preserveCustom = true
    ): array {
        $tables = !empty( $this->allowedTables )
        ? $this->allowedTables
        : $this->fetchAllDbTableNames();

        foreach ( $tables as $tableName ) {
            $tableName = (string) $tableName;
            if ( $tableName === '' ) {
                continue;
            }

            if ( $forceRefresh ) {
                unset( $this->schemas[$tableName] );
                $this->syncTable( $tableName, preserveCustom: $preserveCustom );
            } else {
                $this->get( $tableName );
            }
        }
// В syncAllTables(bool $forceRefresh = false, bool $preserveCustom = true):
        if ( $forceRefresh ) {
            $this->relationManager->syncAll( $preserveCustom );
        }

        return $this->schemas;
    }

    /**
     * Получить все загруженные в данный момент схемы
     *
     * @return array<string, TableSchema>
     */
    public function all(): array
    {
        return $this->schemas;
    }

    public function has( string $tableName ): bool
    {
        return isset( $this->schemas[$tableName] ) || file_exists( $this->getPhpCachePath( $tableName ) );
    }

    /**
     * Полностью удалить файлы кэша с диска (без сохранения ручных настроек)
     */
    public function clearCache( ?string $tableName = null ): bool
    {
        if ( $tableName !== null ) {
            unset( $this->schemas[$tableName] );
            $phpFile  = $this->getPhpCachePath( $tableName );
            $jsonFile = $this->getJsonCachePath( $tableName );

            $deleted = file_exists( $phpFile ) ? @unlink( $phpFile ) : false;
            if ( file_exists( $jsonFile ) ) {
                @unlink( $jsonFile );
            }

            return $deleted;
        }

        $this->schemas = [];
        $files         = glob( $this->cacheDir . DIRECTORY_SEPARATOR . '*_schema.{php,json}', GLOB_BRACE ) ?: [];
        foreach ( $files as $file ) {
            @unlink( $file );
        }

        return true;
    }

    /**
     * Оставляет только те поля из пользовательского списка, которые всё ещё существуют в БД.
     * Если пользователь намеренно оставил список пустым ([]), пустой массив сохранится.
     *
     * @param array<string> $customFields
     * @param array<string> $actualDbFields
     * @return array<string>
     */
    private function filterExistingFields(
        array $customFields,
        array $actualDbFields
    ): array {
        return array_values( array_intersect( $customFields, $actualDbFields ) );
    }

    /**
     * @return array<string>
     */
    private function fetchAllDbTableNames(): array
    {
        $rows   = $this->db->fetchAll( 'SHOW TABLES' );
        $tables = [];

        foreach ( $rows as $row ) {
            $data = is_array( $row ) ? $row : $row->getData();
            $name = (string) reset( $data );
            if ( $name !== '' ) {
                $tables[] = $name;
            }
        }

        return $tables;
    }

    private function loadFromCache( string $tableName ): ?TableSchema
    {
        $file = $this->getPhpCachePath( $tableName );

        if ( !file_exists( $file ) ) {
            return null;
        }

        $data = @include $file;

        return is_array( $data ) ? TableSchema::fromArray( $data ) : null;
    }

    protected function saveToCache( TableSchema $schema ): void
    {
        $this->ensureCacheDir();

        $phpPath = $this->getPhpCachePath( $schema->tableName );
        $export  = var_export( $schema->toArray(), true );
        $content = "<?php\n// Auto-generated table schema for '{$schema->tableName}'\nreturn {$export};\n";

        file_put_contents( $phpPath, $content, LOCK_EX );

        // Сбрасываем скомпилированный байт-код файла в OPcache для мгновенного применения
        if ( function_exists( 'opcache_invalidate' ) ) {
            opcache_invalidate( $phpPath, true );
        }

        if ( $this->generateJson ) {
            $jsonPath = $this->getJsonCachePath( $schema->tableName );
            file_put_contents(
                $jsonPath,
                json_encode( $schema->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ),
                LOCK_EX
            );
        }
    }

    private function atomicWrite(
        string $targetFile,
        string $content
    ): void {
        $tempFile = $this->cacheDir . DIRECTORY_SEPARATOR . 'schema_tmp_' . uniqid( '', true ) . '.tmp';

        if ( @file_put_contents( $tempFile, $content, LOCK_EX ) === false ) {
            throw new RuntimeException( "Failed to write temp schema file: {$tempFile}" );
        }

        try {
            if ( PHP_OS_FAMILY === 'Windows' && file_exists( $targetFile ) ) {
                @unlink( $targetFile );
            }

            if ( !@rename( $tempFile, $targetFile ) ) {
                throw new RuntimeException( "Failed to rename temp file to: {$targetFile}" );
            }
        } catch ( Throwable $e ) {
            @unlink( $tempFile );
            throw $e;
        }
    }

    private function detectPhpType( string $sqlType ): string
    {
        $sqlType = strtolower( $sqlType );
        if ( str_contains( $sqlType, 'tinyint(1)' ) || str_contains( $sqlType, 'bool' ) ) {
            return 'bool';
        }
        if ( str_contains( $sqlType, 'int' ) ) {
            return 'int';
        }
        if ( str_contains( $sqlType, 'decimal' ) || str_contains( $sqlType, 'float' ) || str_contains( $sqlType, 'double' ) ) {
            return 'float';
        }
        if ( str_contains( $sqlType, 'json' ) ) {
            return 'json';
        }

        return 'string';
    }

    private function getPhpCachePath( string $tableName ): string
    {
        return $this->cacheDir . DIRECTORY_SEPARATOR . $tableName . '_schema.php';
    }

    private function getJsonCachePath( string $tableName ): string
    {
        return $this->cacheDir . DIRECTORY_SEPARATOR . $tableName . '_schema.json';
    }

    private function ensureCacheDir(): void
    {
        if ( !is_dir( $this->cacheDir ) && !@mkdir( $this->cacheDir, 0777, true ) && !is_dir( $this->cacheDir ) ) {
            throw new RuntimeException( "Failed to create schema cache directory: {$this->cacheDir}" );
        }
    }

/**
 * Обновить пользовательские настройки полей (displayed, filter, search, sort) и сохранить в кэш
 */
    public function updateFieldSettings(
        string $tableName,
        array  $displayedFields,
        array  $filterFields,
        array  $searchFields,
        array  $sortFields,
        ?array $requiredFields = null
    ): TableSchema {
        $schema = $this->get( $tableName );

        // Фильтруем по реальным колонкам таблицы, чтобы исключить подмену значений в POST
        $schema->displayedFields = $this->filterExistingFields( $displayedFields, $schema->fields );
        $schema->filterFields    = $this->filterExistingFields( $filterFields, $schema->fields );
        $schema->searchFields    = $this->filterExistingFields( $searchFields, $schema->fields );
        $schema->sortFields      = $this->filterExistingFields( $sortFields, $schema->fields );
        if ( $requiredFields !== null ) {
            $customReq = $this->filterExistingFields( $requiredFields, $schema->fields );
            // Жёсткие NOT NULL колонки БД всегда остаются обязательными
            $schema->requiredFields = array_values( array_unique( array_merge( $schema->notNullFields, $customReq ) ) );
        }
        $this->saveToCache( $schema );
        $this->schemas[$tableName] = $schema;

        return $schema;
    }

/**
 * Сохранить изменённые label и hint только в PHP-кэш схемы
 */
    public function updateLabelsAndHints(
        string $tableName,
        array  $labels,
        array  $hints
    ): TableSchema {
        $schema = $this->get( $tableName );

        foreach ( $schema->fields as $field ) {
            if ( array_key_exists( $field, $labels ) ) {
                $schema->labels[$field] = trim( (string) $labels[$field] );
            }
            if ( array_key_exists( $field, $hints ) ) {
                $schema->hints[$field] = trim( (string) $hints[$field] );
            }
            $schema->comments[$field] = $this->buildDbComment(
                $schema->labels[$field] ?? '',
                $schema->hints[$field] ?? ''
            );
        }

        $this->saveToCache( $schema );
        $this->schemas[$tableName] = $schema;

        return $schema;
    }

/**
 * Принудительно перечитать COMMENT из БД и перезаписать labels/hints в кэше
 */
    public function reloadCommentsFromDb( string $tableName ): TableSchema
    {
        $schema  = $this->get( $tableName );
        $columns = $this->db->fetchAll( "SHOW FULL COLUMNS FROM `{$tableName}`" );

        foreach ( $columns as $col ) {
            $field   = (string) $col['Field'];
            $comment = trim( (string) ( $col['Comment'] ?? '' ) );

            $schema->comments[$field] = $comment;
            [$lbl, $hnt]              = $this->splitLabelAndHint( $comment, $field );
            $schema->labels[$field]   = $lbl;
            $schema->hints[$field]    = $hnt;
        }

        $this->saveToCache( $schema );
        $this->schemas[$tableName] = $schema;

        return $schema;
    }

/**
 * Записать текущие labels и hints в реальные COMMENT колонок MySQL
 */
/**
 * Записать текущие labels и hints в реальные COMMENT колонок MySQL
 */
    public function pushCommentsToDb( string $tableName ): void
    {
        $schema  = $this->get( $tableName );
        $columns = $this->db->fetchAll( "SHOW FULL COLUMNS FROM `{$tableName}`" );

        foreach ( $columns as $col ) {
            $field = (string) $col['Field'];
            if ( !in_array( $field, $schema->fields, true ) ) {
                continue;
            }

            $newComment = $this->buildDbComment(
                $schema->labels[$field] ?? '',
                $schema->hints[$field] ?? ''
            );

            // Пропускаем колонки, у которых комментарий в БД уже совпадает
            if ( $newComment === trim( (string) ( $col['Comment'] ?? '' ) ) ) {
                continue;
            }

            $typeSql  = (string) $col['Type'];
            $nullSql  = ( ( $col['Null'] ?? 'YES' ) === 'NO' ) ? 'NOT NULL' : 'NULL';
            $extraRaw = (string) ( $col['Extra'] ?? '' );
            // Вырезаем служебное слово MySQL 8 DEFAULT_GENERATED, оставляя auto_increment или on update CURRENT_TIMESTAMP
            $extraSql   = trim( (string) preg_replace( '/\bDEFAULT_GENERATED\b/i', '', $extraRaw ) );
            $defaultVal = $col['Default'] ?? null;

            $defaultSql = '';
            if ( $defaultVal !== null ) {
                $upperDef = strtoupper( (string) $defaultVal );
                if ( $upperDef === 'CURRENT_TIMESTAMP' || str_starts_with( $upperDef, 'CURRENT_TIMESTAMP(' ) ) {
                    $defaultSql = "DEFAULT {$defaultVal}";
                } else {
                    $escapedDef = str_replace( "'", "''", (string) $defaultVal );
                    $defaultSql = "DEFAULT '{$escapedDef}'";
                }
            } elseif ( $nullSql === 'NULL' && !str_contains( strtolower( $extraSql ), 'auto_increment' ) ) {
                $defaultSql = 'DEFAULT NULL';
            }

            $escapedComment = str_replace( "'", "''", $newComment );

            $parts = array_filter( [
                "ALTER TABLE `{$tableName}` MODIFY COLUMN `{$field}`",
                $typeSql,
                $nullSql,
                $defaultSql,
                $extraSql,
                "COMMENT '{$escapedComment}'",
            ] );

            $this->db->runQuery( implode( ' ', $parts ) );
            $schema->comments[$field] = $newComment;
        }

        $this->saveToCache( $schema );
        $this->schemas[$tableName] = $schema;
    }

    public function splitLabelAndHint(
        string $comment,
        string $fallbackField = ''
    ): array {
        $comment = trim( $comment );
        if ( $comment === '' ) {
            return [$fallbackField, ''];
        }

        if ( preg_match( '/^(.+?)\s*\((.+)\)$/u', $comment, $m ) ) {
            return [trim( $m[1] ), trim( $m[2] )];
        }

        return [$comment, ''];
    }

    public function buildDbComment(
        string $label,
        string $hint
    ): string {
        $label = trim( $label );
        $hint  = trim( $hint );

        if ( $label !== '' && $hint !== '' ) {
            return "{$label} ({$hint})";
        }

        return $label !== '' ? $label : $hint;
    }

}
