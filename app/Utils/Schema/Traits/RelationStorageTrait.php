<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema\Traits;

use RuntimeException;

trait RelationStorageTrait
{
    protected function ensureCacheDir(): void
    {
        if ( !is_dir( $this->cacheDir ) && !mkdir( $this->cacheDir, 0775, true ) && !is_dir( $this->cacheDir ) ) {
            throw new RuntimeException( "Cannot create schema cache directory: {$this->cacheDir}" );
        }
    }

    protected function getStrictPhpPath(): string
    {
        return rtrim( $this->cacheDir, '/\\' ) . DIRECTORY_SEPARATOR . 'relations_map.php';
    }

    protected function getImplicitPhpPath(): string
    {
        return rtrim( $this->cacheDir, '/\\' ) . DIRECTORY_SEPARATOR . 'relations_id.php';
    }

    protected function loadFromCache( string $filePath ): ?array
    {
        if ( !is_file( $filePath ) ) {
            return null;
        }

        $data = require $filePath;

        return is_array( $data ) ? $data : null;
    }

    protected function saveToCache_OLD(
        array  $data,
        string $baseName,
        string $headerComment
    ): void {
        $this->ensureCacheDir();
        ksort( $data );

        $phpPath = rtrim( $this->cacheDir, '/\\' ) . DIRECTORY_SEPARATOR . $baseName . '.php';
        $export  = var_export( $data, true );
        $content = "<?php\n// {$headerComment}\nreturn {$export};\n";

        file_put_contents( $phpPath, $content, LOCK_EX );

        if ( $this->generateJson ) {
            $jsonPath = rtrim( $this->cacheDir, '/\\' ) . DIRECTORY_SEPARATOR . $baseName . '.json';
            file_put_contents(
                $jsonPath,
                json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ),
                LOCK_EX
            );
        }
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

    /**
     * Сохранить или обновить связь из RelationVisualizerController
     */
    public function saveRelation(
        string  $sourceTable,
        string  $relationName,
        array   $config,
        ?string $oldRelationName = null
    ): void {
        $this->ensureLoaded();
        $this->ensureCacheDir();

        $strictMap   = $this->relationsMap ?? [];
        $implicitMap = $this->implicitRelationsMap ?? [];

        $source     = (string) ( $config['source'] ?? 'manual' );
        $isStrictFk = ( $source === 'foreign_key' )
            || ( $oldRelationName !== null && isset( $strictMap[$sourceTable][$oldRelationName] ) );

        if ( $isStrictFk ) {
            if ( $oldRelationName !== null && $oldRelationName !== $relationName ) {
                unset( $strictMap[$sourceTable][$oldRelationName] );
            }
            $config['source']                       = 'foreign_key';
            $strictMap[$sourceTable][$relationName] = $config;

            $this->relationsMap = $strictMap;
            $this->saveToCache( $this->relationsMap, 'relations_map', 'Strict database relations (FOREIGN KEY)' );
        } else {
            if ( $oldRelationName !== null && $oldRelationName !== $relationName ) {
                unset( $implicitMap[$sourceTable][$oldRelationName] );
            }
            $config['source']                         = in_array( $source, ['implicit_id', 'manual'], true ) ? $source : 'manual';
            $implicitMap[$sourceTable][$relationName] = $config;

            $this->implicitRelationsMap = $implicitMap;
            $this->saveToCache( $this->implicitRelationsMap, 'relations_id', 'Implicit database relations (*_id convention)' );
        }
    }

    /**
     * Удалить связь из карты
     */
    public function deleteRelation(
        string $sourceTable,
        string $relationName
    ): void {
        $this->ensureLoaded();
        $this->ensureCacheDir();

        $strictMap   = $this->relationsMap ?? [];
        $implicitMap = $this->implicitRelationsMap ?? [];

        if ( isset( $strictMap[$sourceTable][$relationName] ) ) {
            unset( $strictMap[$sourceTable][$relationName] );
            if ( empty( $strictMap[$sourceTable] ) ) {
                unset( $strictMap[$sourceTable] );
            }
            $this->relationsMap = $strictMap;
            $this->saveToCache( $this->relationsMap, 'relations_map', 'Strict database relations (FOREIGN KEY)' );
        }

        if ( isset( $implicitMap[$sourceTable][$relationName] ) ) {
            unset( $implicitMap[$sourceTable][$relationName] );
            if ( empty( $implicitMap[$sourceTable] ) ) {
                unset( $implicitMap[$sourceTable] );
            }
            $this->implicitRelationsMap = $implicitMap;
            $this->saveToCache( $this->implicitRelationsMap, 'relations_id', 'Implicit database relations (*_id convention)' );
        }
    }
}
