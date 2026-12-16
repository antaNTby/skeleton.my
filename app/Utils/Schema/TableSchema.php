<?php
// app/Utils/Schema/TableSchema.php
// TableSchema.php

declare ( strict_types = 1 );

namespace App\Utils\Schema;

use ArrayAccess;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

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
        public array           $comments = [],
        public array           $labels = [],
        public array           $hints = [],
        public readonly array  $defaults = [],
        public bool            $hasRelations = false,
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
            labels: $data['labels'] ?? [],
            hints: $data['hints'] ?? [],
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
            'labels'           => $this->labels,
            'hints'            => $this->hints,
            'defaults'         => $this->defaults,
            'relations'        => $this->hasRelations,
        ];
    }

    /**
     * Подготавливает данные перед записью в БД, отсекая лишние поля и приводя типы.
     *
     * @throws InvalidArgumentException
     */
    public function prepareData( array $rawData ): array
    {
        $prepared = [];

        foreach ( $rawData as $field => $value ) {
            if ( !in_array( $field, $this->fields, true ) ) {
                continue;
            }

            $phpType       = $this->fieldTypes[$field] ?? 'string';
            $sqlType       = strtolower( $this->sqlTypes[$field] ?? '' );
            $issetCol      = str_starts_with( $sqlType, 'set(' );
            $isDateTimeCol = str_starts_with( $sqlType, 'datetime' ) || str_starts_with( $sqlType, 'timestamp' );

            // 1. Обработка массивов (от checkbox_buttons[] и множественных селектов)
            if ( is_array( $value ) ) {
                $cleanItems = array_values( array_filter(
                    array_map( static fn( $v ) => trim( (string) $v ), $value ),
                    static fn( string $v ) => $v !== ''
                ) );

                if ( $phpType === 'json' || str_starts_with( $sqlType, 'json' ) ) {
                    $prepared[$field] = !empty( $cleanItems )
                    ? json_encode( $cleanItems, JSON_UNESCAPED_UNICODE )
                    : null;
                } else {
                    $prepared[$field] = !empty( $cleanItems )
                    ? implode( ',', $cleanItems )
                    : null;
                }
                continue;
            }

            // 2. Обработка пустых значений
            if ( $value === '' || $value === null ) {
                if ( $phpType === 'bool' || $sqlType === 'tinyint(1)' ) {
                    $prepared[$field] = 0;
                    continue;
                }

                if ( $isDateTimeCol ) {
                    if ( in_array( $field, $this->notNullFields, true ) ) {
                        $label = $this->labels[$field] ?? $field;
                        throw new InvalidArgumentException( "Поле «{$label}» обязательно для заполнения." );
                    }
                    $prepared[$field] = null;
                    continue;
                }

                if ( array_key_exists( $field, $this->defaults ) && $this->defaults[$field] !== null && $value === '' ) {
                    $prepared[$field] = null;
                } else {
                    continue;
                }
                continue;
            }

            // 3. Нормализация DATETIME / TIMESTAMP (Y-m-d\TH:i[:s] -> Y-m-d H:i:s)
            if ( $isDateTimeCol ) {
                $prepared[$field] = $this->normalizeDateTime( $field, $value );
                continue;
            }

            // 4. Стандартное приведение скалярных типов
            $prepared[$field] = match ( $phpType ) {
                'int'   => (int) $value,
                'float' => (float) str_replace( ',', '.', (string) $value ),
                'bool'  => (int) (bool) $value,
                'json'  => is_string( $value ) ? $value : json_encode( $value, JSON_UNESCAPED_UNICODE ),
                default => $isSetCol ? trim( (string) $value ) : (string) $value,
            };
        }

        return $prepared;
    }

    /**
     * Валидирует и приводит дату-время из формата HTML5 datetime-local в формат MySQL (Y-m-d H:i:s).
     *
     * @throws InvalidArgumentException
     */
    private function normalizeDateTime(
        string $field,
        mixed  $value
    ): ?string {
        if ( $value === null ) {
            return null;
        }

        if ( $value instanceof DateTimeInterface ) {
            return $value->format( 'Y-m-d H:i:s' );
        }

        $str = trim( (string) $value );
        if ( $str === '' ) {
            return null;
        }

        $formats = [
            'Y-m-d\TH:i:s', // Нативный datetime-local с секундами (step="1")
            'Y-m-d\TH:i',   // Нативный datetime-local без секунд
            'Y-m-d H:i:s',  // Значение уже в формате MySQL (например, при повторном сохранении)
            'Y-m-d H:i',
        ];

        foreach ( $formats as $format ) {
            $date   = DateTimeImmutable::createFromFormat( '!' . $format, $str );
            $errors = DateTimeImmutable::getLastErrors();

            if (
                $date !== false &&
                ( $errors === false || ( $errors['warning_count'] === 0 && $errors['error_count'] === 0 ) )
            ) {
                return $date->format( 'Y-m-d H:i:s' );
            }
        }

        $label = $this->labels[$field] ?? $field;
        throw new InvalidArgumentException( "Некорректная дата или время в поле «{$label}»: '{$str}'." );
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
    public function uncastRow_OLD( object | array | null $item ): object | array | null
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

    public function uncastRow( object $record ): void
    {
        foreach ( $this->fields as $field ) {
            if ( !isset( $record->$field ) || $record->$field === null ) {
                continue;
            }

            $phpType = $this->fieldTypes[$field] ?? 'string';
            $sqlType = strtolower( $this->sqlTypes[$field] ?? '' );

            if ( $phpType === 'bool' || $sqlType === 'tinyint(1)' ) {
                $record->$field = (bool) $record->$field;
            } elseif ( $phpType === 'int' ) {
                $record->$field = (int) $record->$field;
            } elseif ( $phpType === 'float' ) {
                $record->$field = (float) $record->$field;
            } elseif ( ( $phpType === 'json' || str_starts_with( $sqlType, 'json' ) ) && is_string( $record->$field ) ) {
                $decoded = json_decode( $record->$field, true );
                if ( json_last_error() === JSON_ERROR_NONE ) {
                    $record->$field = $decoded;
                }
            }
        }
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
