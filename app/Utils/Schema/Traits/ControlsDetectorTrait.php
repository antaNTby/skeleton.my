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
        $phpType = $schema->fieldTypes[$fieldName] ?? 'string';
        $sqlType = strtolower( $schema->sqlTypes[$fieldName] ?? '' );

        if ( $fieldName === $schema->primaryKey ) {
            return 'hidden';
        }

        // Проверяем связь belongsTo в RelationManager
        if ( $this->relationManager->findByForeignKey( $schema->tableName, $fieldName ) !== null ) {
            return 'select';
        }

        if ( str_starts_with( $sqlType, 'enum(' ) ) {
            return 'select';
        }

        if ( $fieldName === 'unp' || str_ends_with( $fieldName, '_unp' ) ) {
            return 'input_unp';
        }

        if ( $fieldName === 'email' || str_ends_with( $fieldName, '_email' ) ) {
            return 'input_email';
        }

        return match ( $phpType ) {
            'bool'     => 'switch',
            'int', 'float' => 'input_number',
            'date'     => 'input_date',
            'datetime' => 'datetime',
            'json'     => 'textarea',
            default    =>( str_contains( $sqlType, 'text' ) || $this->extractMaxLength( $sqlType ) > 255 )
            ? 'textarea'
            : 'input_text',
        };
    }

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

        if ( in_array( $detectedType, ['select', 'select_search'], true ) ) {
            return (array) ( $overrides['options'] ?? [] );
        }

        return [];
    }

    /**
     * Разделяет комментарий колонки вида "Заголовок (Подсказка в скобках)" на label и hint
     *
     * @return array{0: string, 1: string}
     */
    protected function splitLabelAndHint(
        string $comment,
        string $fallback
    ): array {
        if ( $comment === '' ) {
            return [$fallback, ''];
        }

        if ( preg_match( '/^(.+?)\s*\((.+)\)$/u', $comment, $m ) ) {
            return [trim( $m[1] ), trim( $m[2] )];
        }

        return [$comment, ''];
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
