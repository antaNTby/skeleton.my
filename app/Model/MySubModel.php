<?php

declare ( strict_types = 1 );

namespace App\Model;

use App\Utils\Schema\RelationManager;
use App\Utils\Schema\SchemaManager;
use App\Utils\Schema\TableSchema;
use Flight;
use flight\ActiveRecord;

class MySubModel extends ActiveRecord
{
    protected TableSchema $tableSchema;
    protected SchemaManager $schemaManager;
    protected RelationManager $relationManager;

    /** @var array<string> Список связей для жадной загрузки */
    protected array $eagerRelations = [];

    public function __construct(
                         $databaseConnection,
        string           $table_name,
        ?SchemaManager   $schemaManager = null,
        ?RelationManager $relationManager = null,
    ) {
        $this->schemaManager   = $schemaManager ?? Flight::make( SchemaManager::class );
        $this->relationManager = $relationManager ?? Flight::make( RelationManager::class );

        $this->tableSchema = $this->schemaManager->get( $table_name );

        parent::__construct( $databaseConnection, $table_name, [
            'primaryKey' => $this->tableSchema->primaryKey,
            'relations'  => $this->buildActiveRecordRelations( $table_name ),
        ] );
    }

    public function schema(): TableSchema
    {
        return $this->tableSchema;
    }

    /**
     * Создать экземпляр модели для связанной таблицы
     */
    public function createRelatedModel( string $targetTable ): self
    {
        return new self(
            $this->databaseConnection,
            $targetTable,
            $this->schemaManager,
            $this->relationManager
        );
    }

    /**
     * Указать связи для жадной загрузки: $model->with(['seller', 'buyer'])->findAll()
     */
    public function with( $relations ): static
    {
        $list                 = is_array( $relations ) ? $relations : [$relations];
        $this->eagerRelations = array_values( array_unique( array_merge( $this->eagerRelations, $list ) ) );

        return $this;
    }

    /**
     * Сброс состояния модели и параметров запроса (включая список with)
     */
    public function reset( bool $include_query_data = true ): static
    {
        if ( $include_query_data ) {
            $this->eagerRelations = [];
        }

        return parent::reset( $include_query_data );
    }

    /**
     * Безопасная загрузка данных из $_POST (отсекает лишние поля и приводит типы)
     */
    public function fill( array $rawData ): static
    {
        $cleanData = $this->tableSchema->prepareData( $rawData );
        unset( $cleanData[$this->tableSchema->primaryKey] );

        return $this->copyFrom( $cleanData );
    }

    /**
     * Применить выборку колонок, фильтрацию, поиск и сортировку из $_GET по настройкам схемы
     */

    public function applyQuery(

        array $queryParams = [],
        bool  $onlyDisplayed = true,
        bool  $applyPagination = true,
        ?int  $offset = null,
        ?int  $limit = null

    ): static {
        $schema = $this->tableSchema;
        $pk     = $schema->primaryKey;

        // 1. Выбираем только разрешённые колонки (только если не делаем COUNT(*))
        if ( $applyPagination && $onlyDisplayed && !empty( $schema->displayedFields ) ) {
            $cols = $schema->displayedFields;
            if ( !in_array( $pk, $cols, true ) ) {
                array_unshift( $cols, $pk );
            }

            foreach ( $this->eagerRelations as $relName ) {
                $rel = $this->relationManager->get( $this->table, $relName );
                if ( ( $rel['type'] ?? '' ) === 'belongsTo' && !empty( $rel['foreign_key'] ) ) {
                    $fk = $rel['foreign_key'];
                    if ( !in_array( $fk, $cols, true ) ) {
                        $cols[] = $fk;
                    }
                }
            }

            $this->select( ...$cols );
        }

        // 2. Точные фильтры (?filter[status]=active)
        $filters = is_array( $queryParams['filter'] ?? null ) ? $queryParams['filter'] : [];
        foreach ( $filters as $field => $value ) {
            if ( $value === '' || $value === null ) {
                continue;
            }
            if ( !in_array( $field, $schema->filterFields, true ) ) {
                continue;
            }
            $this->eq( $field, $value );
        }

        // 3. Поиск (?search=...)
        $search = trim( (string) ( $queryParams['search'] ?? '' ) );
        if ( $search !== '' && !empty( $schema->searchFields ) ) {
            $this->startWrap();
            foreach ( $schema->searchFields as $index => $field ) {
                if ( $index === 0 ) {
                    $this->like( $field, "%{$search}%" );
                } else {
                    $this->orLike( $field, "%{$search}%" );
                }
            }
            $this->endWrap( 'AND' );
        }

        // 4. Сортировка и LIMIT/OFFSET (только для основной выборки строк)
        if ( $applyPagination ) {
            $sortCol = (string) ( $queryParams['sort'] ?? $pk );
            $dir     = strtoupper( (string) ( $queryParams['dir'] ?? 'ASC' ) ) === 'DESC' ? 'DESC' : 'ASC';

            if ( !in_array( $sortCol, $schema->sortFields, true ) ) {
                $sortCol = $pk;
            }
            $this->orderByColumn( $sortCol, $dir );

            $page   = max( 1, (int) ( $queryParams['page'] ?? 1 ) );
            $limit  = max( 1, min( 200, (int) ( $queryParams['limit'] ?? 20 ) ) );
            $offset = ( $page - 1 ) * $limit;

            $this->limit( $offset, $limit );
        }

        return $this;
    }

    public function applyQuery_OLDS(
        array $queryParams = [],
        bool  $onlyDisplayed = true
    ): static
    {
        $schema = $this->tableSchema;
        $pk     = $schema->primaryKey;

        // 1. Выбираем только разрешённые для показа колонки (обязательно включая PK и внешние ключи для with)
        if ( $onlyDisplayed && !empty( $schema->displayedFields ) ) {
            $cols = $schema->displayedFields;
            if ( !in_array( $pk, $cols, true ) ) {
                array_unshift( $cols, $pk );
            }

            // Если заказана жадная загрузка belongsTo — гарантируем наличие их foreign_key в SELECT
            foreach ( $this->eagerRelations as $relName ) {
                $rel = $this->relationManager->get( $this->table, $relName );
                if ( ( $rel['type'] ?? '' ) === 'belongsTo' && !empty( $rel['foreign_key'] ) ) {
                    $fk = $rel['foreign_key'];
                    if ( !in_array( $fk, $cols, true ) ) {
                        $cols[] = $fk;
                    }
                }
            }

            $this->select( ...$cols );
        }

        // 2. Точные фильтры (?filter[status]=active&filter[seller_id]=5) по filterFields
        $filters = is_array( $queryParams['filter'] ?? null ) ? $queryParams['filter'] : [];
        foreach ( $filters as $field => $value ) {
            if ( $value === '' || $value === null ) {
                continue;
            }
            if ( !in_array( $field, $schema->filterFields, true ) ) {
                continue;
            }
            $this->eq( $field, $value );
        }

        // 3. Поиск (?search=...) по searchFields
        $search = trim( (string) ( $queryParams['search'] ?? '' ) );
        if ( $search !== '' && !empty( $schema->searchFields ) ) {
            $this->startWrap();
            foreach ( $schema->searchFields as $index => $field ) {
                if ( $index === 0 ) {
                    $this->like( $field, "%{$search}%" );
                } else {
                    $this->orLike( $field, "%{$search}%" );
                }
            }
            $this->endWrap( 'AND' );
        }

        // 4. Безопасная сортировка (?sort=id&dir=ASC) по sortFields
        $sortCol = (string) ( $queryParams['sort'] ?? $pk );
        $dir     = strtoupper( (string) ( $queryParams['dir'] ?? 'ASC' ) ) === 'DESC' ? 'DESC' : 'ASC';

        if ( !in_array( $sortCol, $schema->sortFields, true ) ) {
            $sortCol = $pk;
        }
        $this->orderByColumn( $sortCol, $dir );

        return $this;
    }

    /**
     * Получить списки [id => display_field] для <select> в формах и фильтрах через ActiveRecord
     *
     * @return array<string, array<int|string, string>>
     */
    public function getSelectOptions(): array
    {
        $options = [];

        foreach ( $this->relationManager->forTable( $this->table ) as $rel ) {
            if ( ( $rel['type'] ?? '' ) !== 'belongsTo' ) {
                continue;
            }

            $targetTable  = $rel['table'];
            $ownerKey     = $rel['owner_key'] ?? 'id';
            $displayField = $rel['display_field'] ?? $ownerKey;
            $fkColumn     = $rel['foreign_key'];

            $relatedModel = $this->createRelatedModel( $targetTable );
            $records      = $relatedModel
                ->select( $ownerKey, $displayField )
                ->orderByColumn( $displayField, 'ASC' )
                ->findAll();

            $pairs = [];
            foreach ( $records as $record ) {
                $pairs[$record->$ownerKey] = (string) ( $record->$displayField ?? '' );
            }

            $options[$fkColumn] = $pairs;
        }

        return $options;
    }

    /**
     * Событие ActiveRecord: приведение типов и жадная загрузка после find()
     */
    protected function afterFind( self $self ): void
    {
        $self->tableSchema->uncastRow( $self );

        if ( !empty( $this->eagerRelations ) ) {
            $this->loadMyEagerRelations( [$self], $this->eagerRelations );
        }
    }

    /**
     * Событие ActiveRecord: приведение типов и жадная загрузка после findAll()
     *
     * @param array<int, self> $results
     */
    protected function afterFindAll( array $results ): void
    {
        foreach ( $results as $record ) {
            $record->tableSchema->uncastRow( $record );
        }

        if ( !empty( $this->eagerRelations ) && !empty( $results ) ) {
            $this->loadMyEagerRelations( $results, $this->eagerRelations );
        }
    }

    /**
     * Жадная загрузка связей belongsTo / hasOne / hasMany за 1 запрос на каждую связь (без N+1)
     *
     * @param array<int, self> $records
     * @param array<string> $relationNames
     */
    protected function loadMyEagerRelations(
        array $records,
        array $relationNames
    ): void {
        foreach ( $relationNames as $relName ) {
            $relConfig = $this->relationManager->get( $this->table, $relName );
            if ( $relConfig === null ) {
                continue;
            }

            $type       = $relConfig['type'] ?? '';
            $targetTbl  = $relConfig['table'];
            $foreignKey = $relConfig['foreign_key'];
            $ownerKey   = $relConfig['owner_key'] ?? 'id';

            if ( $type === 'belongsTo' ) {
                $ids = [];
                foreach ( $records as $rec ) {
                    $val = $rec->$foreignKey ?? null;
                    if ( $val !== null && $val !== '' ) {
                        $ids[$val] = $val;
                    }
                }

                if ( empty( $ids ) ) {
                    foreach ( $records as $rec ) {
                        $rec->setCustomData( $relName, null );
                    }
                    continue;
                }

                $relatedModel = $this->createRelatedModel( $targetTbl );
                $relatedRows  = $relatedModel->in( $ownerKey, array_values( $ids ) )->findAll();

                $indexed = [];
                foreach ( $relatedRows as $rRow ) {
                    $indexed[$rRow->$ownerKey] = $rRow;
                }

                foreach ( $records as $rec ) {
                    $fkVal = $rec->$foreignKey ?? null;
                    $rec->setCustomData( $relName, ( $fkVal !== null && isset( $indexed[$fkVal] ) ) ? $indexed[$fkVal] : null );
                }
            } elseif ( $type === 'hasMany' || $type === 'hasOne' ) {
                $ownerIds = [];
                foreach ( $records as $rec ) {
                    $val = $rec->$ownerKey ?? null;
                    if ( $val !== null && $val !== '' ) {
                        $ownerIds[$val] = $val;
                    }
                }

                if ( empty( $ownerIds ) ) {
                    foreach ( $records as $rec ) {
                        $rec->setCustomData( $relName, $type === 'hasMany' ? [] : null );
                    }
                    continue;
                }

                $relatedModel = $this->createRelatedModel( $targetTbl );
                $childRows    = $relatedModel->in( $foreignKey, array_values( $ownerIds ) )->findAll();

                $grouped = [];
                foreach ( $childRows as $cRow ) {
                    $grouped[$cRow->$foreignKey][] = $cRow;
                }

                foreach ( $records as $rec ) {
                    $pkVal = $rec->$ownerKey ?? null;
                    $list  = ( $pkVal !== null && isset( $grouped[$pkVal] ) ) ? $grouped[$pkVal] : [];
                    $rec->setCustomData( $relName, $type === 'hasMany' ? $list : ( $list[0] ?? null ) );
                }
            }
        }
    }
/**
 * Преобразует конфигурацию из RelationManager в формат flight\ActiveRecord
 */
    private function buildActiveRecordRelations( string $tableName ): array
    {
        $arRelations = [];
        foreach ( $this->relationManager->forTable( $tableName ) as $relName => $rel ) {
            $arType = match ( $rel['type'] ?? '' ) {
                'belongsTo' => self::BELONGS_TO,
                'hasMany'   => self::HAS_MANY,
                'hasOne'    => self::HAS_ONE,
                default     => null,
            };
            if ( $arType === null ) {
                continue;
            }
            $arRelations[$relName] = [
                $arType,
                static::class,
                $rel['foreign_key'],
                ['from' => $rel['table']],
            ];
        }

        return $arRelations;
    }
}
