<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema\Traits;

trait RelationDetectorTrait
{
    /**
     * Получить карту всех таблиц и их колонок из текущей БД
     *
     * @return array<string, array<string>>
     */
    protected function fetchAllDbColumnsMap(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT TABLE_NAME, COLUMN_NAME
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
             ORDER BY TABLE_NAME, ORDINAL_POSITION'
        );

        $map = [];
        foreach ( $rows as $row ) {
            $tbl         = (string) $row['TABLE_NAME'];
            $col         = (string) $row['COLUMN_NAME'];
            $map[$tbl][] = $col;
        }

        return $map;
    }

    /**
     * Обнаружение жёстких FOREIGN KEY из INFORMATION_SCHEMA
     */
    protected function detectStrictDbRelations( array $dbColumnsMap ): array
    {
        $rows = $this->db->fetchAll(
            'SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY TABLE_NAME, COLUMN_NAME'
        );

        $relations = [];

        foreach ( $rows as $row ) {
            $srcTable = (string) $row['TABLE_NAME'];
            $fkCol    = (string) $row['COLUMN_NAME'];
            $dstTable = (string) $row['REFERENCED_TABLE_NAME'];
            $pkCol    = (string) ( $row['REFERENCED_COLUMN_NAME'] ?? 'id' );

            // 1. Прямая связь belongsTo (например, orders.seller_id -> companies.id)
            $belongsName                        = $this->makeBelongsToName( $fkCol, $dstTable );
            $relations[$srcTable][$belongsName] = [
                'type'          => 'belongsTo',
                'source'        => 'foreign_key',
                'table'         => $dstTable,
                'foreign_key'   => $fkCol,
                'owner_key'     => $pkCol,
                'display_field' => $this->guessDisplayField( $dbColumnsMap[$dstTable] ?? [], $pkCol ),
            ];

            // 2. Обратная связь hasMany (например, companies -> orders)
            $hasManyName                        = $this->makeHasManyName( $srcTable, $fkCol, $dstTable );
            $relations[$dstTable][$hasManyName] = [
                'type'        => 'hasMany',
                'source'      => 'foreign_key',
                'table'       => $srcTable,
                'foreign_key' => $fkCol,
                'owner_key'   => $pkCol,
            ];
        }

        return $relations;
    }

    /**
     * Обнаружение неявных связей по соглашению *_id (без жёсткого FK)
     */
    protected function detectImplicitIdRelations(
        array $dbColumnsMap,
        array $strictRelations
    ): array {
        $relations = [];

        foreach ( $dbColumnsMap as $srcTable => $columns ) {
            foreach ( $columns as $col ) {
                if ( !str_ends_with( $col, '_id' ) || $col === 'id' ) {
                    continue;
                }

                // Пропускаем, если эта колонка уже покрыта жёстким FK
                if ( $this->isColumnCoveredByStrict( $strictRelations[$srcTable] ?? [], $col ) ) {
                    continue;
                }

                $dstTable = $this->resolveTargetTableByColumn( $col, array_keys( $dbColumnsMap ) );
                if ( $dstTable === null ) {
                    continue;
                }

                $belongsName                        = $this->makeBelongsToName( $col, $dstTable );
                $relations[$srcTable][$belongsName] = [
                    'type'          => 'belongsTo',
                    'source'        => 'implicit_id',
                    'table'         => $dstTable,
                    'foreign_key'   => $col,
                    'owner_key'     => 'id',
                    'display_field' => $this->guessDisplayField( $dbColumnsMap[$dstTable] ?? [], 'id' ),
                ];

                $hasManyName                        = $this->makeHasManyName( $srcTable, $col, $dstTable );
                $relations[$dstTable][$hasManyName] = [
                    'type'        => 'hasMany',
                    'source'      => 'implicit_id',
                    'table'       => $srcTable,
                    'foreign_key' => $col,
                    'owner_key'   => 'id',
                ];
            }
        }

        return $relations;
    }

    /**
     * Слияние автообнаруженных связей с сохранёнными по сигнатуре (type|table|foreign_key|owner_key)
     */
    protected function mergeRelationsBySignature(
        array $autoMap,
        array $existingMap,
        bool  $preserveCustom,
        bool  $keepManual
    ): array {
        if ( !$preserveCustom ) {
            return $autoMap;
        }

        $indexedExisting = [];
        foreach ( $existingMap as $table => $rels ) {
            foreach ( $rels as $relName => $relCfg ) {
                $sig                           = $this->buildRelationSignature( $relCfg );
                $indexedExisting[$table][$sig] = [
                    'name'   => $relName,
                    'config' => $relCfg,
                ];
            }
        }

        $result = [];

        foreach ( $autoMap as $table => $rels ) {
            foreach ( $rels as $autoName => $autoCfg ) {
                $sig = $this->buildRelationSignature( $autoCfg );

                if ( isset( $indexedExisting[$table][$sig] ) ) {
                    $savedName = $indexedExisting[$table][$sig]['name'];
                    $savedCfg  = $indexedExisting[$table][$sig]['config'];

                    if ( !empty( $savedCfg['display_field'] ) ) {
                        $autoCfg['display_field'] = $savedCfg['display_field'];
                    }

                    $result[$table][$savedName] = $autoCfg;
                } else {
                    $result[$table][$autoName] = $autoCfg;
                }
            }
        }

        if ( $keepManual ) {
            foreach ( $existingMap as $table => $rels ) {
                foreach ( $rels as $relName => $relCfg ) {
                    if ( ( $relCfg['source'] ?? '' ) === 'manual' && !isset( $result[$table][$relName] ) ) {
                        $result[$table][$relName] = $relCfg;
                    }
                }
            }
        }

        return $result;
    }

    protected function buildRelationSignature( array $rel ): string
    {
        return implode( '|', [
            (string) ( $rel['type'] ?? '' ),
            (string) ( $rel['table'] ?? '' ),
            (string) ( $rel['foreign_key'] ?? '' ),
            (string) ( $rel['owner_key'] ?? 'id' ),
        ] );
    }

    private function makeBelongsToName(
        string $fkCol,
        string $dstTable
    ): string {
        if ( str_ends_with( $fkCol, '_id' ) ) {
            return substr( $fkCol, 0, -3 );
        }

        return ltrim( $dstTable, '_' );
    }

    private function makeHasManyName(
        string $srcTable,
        string $fkCol,
        string $dstTable
    ): string {
        $cleanSrc = ltrim( $srcTable, '_' );
        $cleanDst = ltrim( $dstTable, '_' );

        // Убираем дублирующийся префикс родительской таблицы (company_bank_accounts -> bank_accounts)
        $singularDst = rtrim( $cleanDst, 's' );
        if ( str_starts_with( $cleanSrc, $singularDst . '_' ) ) {
            $cleanSrc = substr( $cleanSrc, strlen( $singularDst ) + 1 );
        } elseif ( str_starts_with( $cleanSrc, 'company_' ) && $cleanDst === 'companies' ) {
            $cleanSrc = substr( $cleanSrc, 8 );
        }

        $baseCol = str_ends_with( $fkCol, '_id' ) ? substr( $fkCol, 0, -3 ) : $fkCol;

        // Если внешний ключ отличается от имени целевой таблицы (seller_id vs companies), уточняем суффиксом
        if ( $baseCol !== $singularDst && $baseCol !== $cleanDst && $baseCol !== 'company' ) {
            return $cleanSrc . '_as_' . $baseCol;
        }

        return $cleanSrc;
    }

    private function resolveTargetTableByColumn(
        string $fkCol,
        array  $allTables
    ): ?string {
        $base = substr( $fkCol, 0, -3 ); // seller_id -> seller, opf_id -> opf, user_id -> user

        $candidates = [
            $base,
            $base . 's',
            ( str_ends_with( $base, 'y' ) ? substr( $base, 0, -1 ) . 'ies' : $base . 'es' ),
            '__dict_' . $base,
            '__dict_' . $base . 's',
        ];

        foreach ( $candidates as $candidate ) {
            if ( in_array( $candidate, $allTables, true ) ) {
                return $candidate;
            }
        }

        return null;
    }

    private function guessDisplayField(
        array  $targetColumns,
        string $fallback
    ): string {
        $preferred = ['name', 'short_name', 'full_name', 'title', 'username', 'email', 'number', 'code'];

        foreach ( $preferred as $col ) {
            if ( in_array( $col, $targetColumns, true ) ) {
                return $col;
            }
        }

        return $fallback;
    }

    private function isColumnCoveredByStrict(
        array  $tableRelations,
        string $col
    ): bool {
        foreach ( $tableRelations as $rel ) {
            if ( ( $rel['type'] ?? '' ) === 'belongsTo' && ( $rel['foreign_key'] ?? '' ) === $col ) {
                return true;
            }
        }

        return false;
    }
}
