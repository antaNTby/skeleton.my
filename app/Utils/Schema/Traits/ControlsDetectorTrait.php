<?php
// ControlsDetectorTrait.php

declare ( strict_types = 1 );

namespace App\Utils\Schema\Traits;

use App\Utils\Schema\TableSchema;

trait ControlsDetectorTrait
{
    /**
     * Правила анализа схемы БД и связей для автоматического подбора типа контрола
     */
    public function detectControlType(
        TableSchema $schema,
        string      $fieldName
    ): string {
        $sqlType  = strtolower( trim( $schema->sqlTypes[$fieldName] ?? '' ) );
        $baseType = preg_replace( '/\(.*$/', '', $sqlType ); // 'varchar(255)' -> 'varchar', 'tinyint(1)' -> 'tinyint'

        // 1. Первичный ключ
        if ( $fieldName === $schema->primaryKey ) {
            return 'hidden';
        }

        // 2. Внешние ключи (связь belongsTo из RelationManager)
/*        if ( $this->relationManager->findByForeignKey( $schema->tableName, $fieldName ) !== null ) {
            return 'select';
        }
*/
        // 2. Внешние ключи (связь belongsTo из RelationManager)
        if ( $this->relationManager->findByForeignKey( $schema->tableName, $fieldName ) !== null ) {
            return 'relation_select';
        }

        // 3. Перечисления ENUM / SET
        if ( $baseType === 'enum' || $baseType === 'set' ) {
            return 'select';
        }

        // 4. Семантические имена полей (УНП, Email)
        if ( $fieldName === 'unp' || str_ends_with( $fieldName, '_unp' ) ) {
            return 'input_unp';
        }

        if ( $fieldName === 'email' || str_ends_with( $fieldName, '_email' ) ) {
            return 'input_email';
        }

        // 5. Точный подбор по типу колонки MySQL ($sqlType / $baseType)
        if ( $sqlType === 'tinyint(1)' || $baseType === 'bool' || $baseType === 'boolean' ) {
            return 'switch';
        }

        return match ( $baseType ) {
            'tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint',
            'decimal', 'numeric', 'float', 'double', 'real' => 'input_number',

            'date'  => 'input_date',
            'datetime', 'timestamp' => 'input_datetime',

            'text', 'tinytext', 'mediumtext', 'longtext',
            'json', 'blob', 'mediumblob', 'longblob' => 'textarea',

            'varchar', 'char'       => ( $this->extractMaxLength( $sqlType ) > 255 )
            ? 'textarea'
            : 'input_text',

            default => 'input_text',
        };
    }

    // Строки 69–89:
    protected function resolveOptions(
        TableSchema $schema,
        string      $fieldName,
        string      $sqlType,
        string      $detectedType,
        array       $overrides
    ): array {
        if ( !empty( $overrides['options'] ) ) {
            return (array) $overrides['options'];
        }

        if ( str_starts_with( $sqlType, 'enum(' ) ) {
            return $this->parseEnumOptions( $schema->sqlTypes[$fieldName] ?? '' );
        }

        if ( $detectedType === 'relation_select' ) {
            $relationMeta = $this->relationManager->findByForeignKey( $schema->tableName, $fieldName );
            if ( $relationMeta !== null ) {
                return $this->relationManager->getOptionsForRelation( $relationMeta );
            }
        }

        if ( in_array( $detectedType, ['select', 'select_search', 'relation_select', 'radio', 'radio_buttons', 'checkbox_buttons', 'input_datalist'], true ) ) {
            return (array) ( $overrides['options'] ?? [] );
        }

        return [];
    }

    protected function parseEnumOptions( string $rawSqlType ): array
    {
        if ( !preg_match( '/^enum\((.+)\)$/i', trim( $rawSqlType ), $matches ) ) {
            return [];
        }

        $values  = str_getcsv( $matches[1], ',', "'", '\\' );
        $options = [];

        foreach ( $values as $val ) {
            if ( $val !== null && $val !== '' ) {
                $options[$val] = $val;
            }
        }

        return $options;
    }

    protected function extractMaxLength( string $sqlType ): int
    {
        if ( preg_match( '/\((\d+)\)/', $sqlType, $m ) ) {
            return (int) $m[1];
        }

        return 0;
    }
}
