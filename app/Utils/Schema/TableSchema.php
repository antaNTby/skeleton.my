<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema;

use ArrayAccess;
use DateTimeInterface;

final class TableSchema
{
    public function __construct(
        public readonly string $tableName,
        public readonly string $primaryKey = 'id',
        public readonly array  $fields = [],
        public array           $displayedFields = [],
        public array           $filterFields = [],
        public array           $searchFields = [],
        public array           $sortFields = [],
        public array           $requiredFields = [],
        public array           $notNullFields = [],
        public readonly array  $fieldTypes = [],
        public readonly array  $sqlTypes = [],
        public readonly array  $comments = [],
        public readonly array  $defaults = [],
        public readonly bool   $hasRelations = false,
    ) {
    }

    public static function fromArray( array $data ): self
    {
        $info   = $data['table_info'] ?? [];
        $fields = $data['fields'] ?? [];

        return new self(
            tableName: (string) ( $info['name'] ?? '' ),
            primaryKey: (string) ( $info['primaryKey'] ?? 'id' ),
            fields: $fields,
            displayedFields: array_values( $data['displayed_fields'] ?? $fields ),
            filterFields: array_values( $data['filter_fields'] ?? $fields ),
            searchFields: array_values( $data['search_fields'] ?? $fields ),
            sortFields: array_values( $data['sort_fields'] ?? $fields ),
            requiredFields: $data['required_fields'] ?? [],
            notNullFields: $data['not_null_fields'] ?? [],
            fieldTypes: $data['field_types'] ?? [],
            sqlTypes: $data['sql_types'] ?? [],
            comments: $data['comments'] ?? [],
            defaults: $data['defaults'] ?? [],
            hasRelations: (bool) ( $data['relations'] ?? false ),
        );
    }

    public function toArray(): array
    {
        return [
            'table_info'       => [
                'name'       => $this->tableName,
                'primaryKey' => $this->primaryKey,
                'fieldsList' => implode( ',', $this->fields ),
            ],
            'fields'           => $this->fields,
            'displayed_fields' => $this->displayedFields,
            'filter_fields'    => $this->filterFields,
            'search_fields'    => $this->searchFields,
            'sort_fields'      => $this->sortFields,
            'required_fields'  => $this->requiredFields,
            'not_null_fields'  => $this->notNullFields,
            'field_types'      => $this->fieldTypes,
            'sql_types'        => $this->sqlTypes,
            'comments'         => $this->comments,
            'defaults'         => $this->defaults,
            'relations'        => $this->hasRelations,
        ];
    }
    // ... остальные методы без изменений ...

    /**
     * Подготавливает данные перед записью в БД, отсекая лишние поля и приводя типы
     */
    public function prepareData( array $data ): array
    {
        if ( !empty( $this->fields ) ) {
            $data = array_intersect_key( $data, array_flip( $this->fields ) );
        }

        return $this->castFields( $data );
    }

    /**
     * Приводит значения полей к SQL-совместимым типам перед сохранением
     */
    public function castFields( array $data ): array
    {
        foreach ( $data as $key => $value ) {
            if ( !isset( $this->fieldTypes[$key] ) || $value === null ) {
                continue;
            }
            // Пустая строка для числовых и дата/время колонок превращается в SQL NULL
            $sqlType = strtolower( $this->sqlTypes[$key] ?? '' );
            if ( $value === '' && (
                in_array( $this->fieldTypes[$key], ['int', 'float', 'bool'], true )
                || str_contains( $sqlType, 'date' )
                || str_contains( $sqlType, 'time' )
            ) ) {
                $data[$key] = null;
                continue;
            }

            if ( $value instanceof DateTimeInterface ) {
                $data[$key] = $value->format( 'Y-m-d H:i:s' );
                continue;
            }

            $data[$key] = match ( $this->fieldTypes[$key] ) {
                'int'   => (int) $value,
                'float' => (float) $value,
                'bool'  => (bool) $value,
                'json'  => is_array( $value ) || is_object( $value )
                ? json_encode( $value, JSON_UNESCAPED_UNICODE )
                : (string) $value,
                default => is_array( $value ) ? (string) reset( $value ) : (string) $value,
            };
        }

        return $data;
    }

    /**
     * Приведение типов для строки из SimplePdo (Collection, ActiveRecord, stdClass или array)
     */
    public function uncastRow( object | array | null $item ): object | array | null
    {
        if ( $item === null || empty( $this->fieldTypes ) ) {
            return $item;
        }

        $isArrayLike = is_array( $item ) || $item instanceof ArrayAccess;

        foreach ( $this->fieldTypes as $key => $targetType ) {
            if ( $isArrayLike ) {
                if ( !isset( $item[$key] ) || $item[$key] === null ) {
                    continue;
                }
                $item[$key] = $this->castValueToPhp( $item[$key], $targetType );
            } else {
                // isset($item->$key) сработает и для обычных свойств stdClass, и для магического __isset в ActiveRecord
                if ( !isset( $item->$key ) ) {
                    continue;
                }
                $item->$key = $this->castValueToPhp( $item->$key, $targetType );
            }
        }

        return $item;
    }

    public function uncastMany( array $items ): array
    {
        foreach ( $items as &$item ) {
            if ( is_object( $item ) || is_array( $item ) ) {
                $item = $this->uncastRow( $item );
            }
        }
        unset( $item );

        return $items;
    }

    private function castValueToPhp(
        mixed  $value,
        string $targetType
    ): mixed {
        return match ( $targetType ) {
            'int'   => (int) $value,
            'float' => (float) $value,
            'bool'  => (bool) $value,
            'json'  => is_string( $value ) ? ( json_decode( $value, true ) ?? [] ) : $value,
            default => (string) $value,
        };
    }
}
