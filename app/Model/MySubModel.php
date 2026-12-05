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
        // Если менеджеры не переданы явно — достаём из контейнера Flight
        $this->schemaManager   = $schemaManager ?? Flight::make( SchemaManager::class );
        $this->relationManager = $relationManager ?? Flight::make( RelationManager::class );

        $this->tableSchema = $this->schemaManager->get( $table_name );

        // Конвертируем наши связи из RelationManager в формат flight\ActiveRecord
        $arRelations = $this->buildActiveRecordRelations( $table_name );

        parent::__construct( $databaseConnection, $table_name, [
            'primaryKey' => $this->tableSchema->primaryKey,
            'relations'  => $arRelations,
        ] );
    }

    public function schema(): TableSchema
    {
        return $this->tableSchema;
    }

    /**
     * Динамическое создание экземпляра связанной модели (нужно для работы with() и ленивой загрузки в ActiveRecord)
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
     * Безопасная загрузка данных из $_POST (отсекает лишние поля и приводит типы)
     */
    public function fill( array $rawData ): static
    {
        $cleanData = $this->tableSchema->prepareData( $rawData );
        unset( $cleanData[$this->tableSchema->primaryKey] );

        return $this->copyFrom( $cleanData );
    }

    /**
     * Применить фильтрацию, поиск и сортировку из $_GET по настроенным чекбоксам схемы
     */
    public function applyQuery(
        array $queryParams = [],
        bool  $onlyDisplayed = true
    ): static
    {
        $schema = $this->tableSchema;
        $pk     = $schema->primaryKey;

        // 1. Выбираем только отмеченные в визуализаторе колонки (обязательно оставляя PK)
        if ( $onlyDisplayed && !empty( $schema->displayedFields ) ) {
            $cols = $schema->displayedFields;
            if ( !in_array( $pk, $cols, true ) ) {
                array_unshift( $cols, $pk );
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

// 3. Поиск (?search=...) по searchFields (совместимо с flightphp/active-record v0.7.3)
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
     * Событие ActiveRecord: приводим типы после загрузки одной записи (find)
     */
    protected function afterFind( self $self ): void
    {
        $self->tableSchema->uncastRow( $self );
    }

    /**
     * Событие ActiveRecord: приводим типы после загрузки списка (findAll)
     *
     * @param array<int, self> $results
     */
    protected function afterFindAll( array $results ): void
    {
        foreach ( $results as $record ) {
            $record->tableSchema->uncastRow( $record );
        }
    }

    /**
     * Получить списки [id => display_field] для <select> в формах и фильтрах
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

            $relatedModel = new self(
                $this->databaseConnection,
                $targetTable,
                $this->schemaManager,
                $this->relationManager
            );

            $records = $relatedModel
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

            // В flight\ActiveRecord второй элемент — имя класса модели, а третий — foreign_key
            $arRelations[$relName] = [
                $arType,
                static::class,
                $rel['foreign_key'],
                ['from' => $rel['table']], // указываем целевую таблицу, так как класс модели общий (MySubModel)
            ];
        }

        return $arRelations;
    }

/**
 * Указать связи для жадной загрузки: $model->with(['seller', 'buyer'])->findAll()
 */
    public function with( string | array $relations ): static
    {
        $list                 = is_array( $relations ) ? $relations : [$relations];
        $this->eagerRelations = array_values( array_unique( array_merge( $this->eagerRelations, $list ) ) );

        return $this;
    }

    protected function afterFind( self $self ): void
    {
        $self->tableSchema->uncastRow( $self );

        if ( !empty( $this->eagerRelations ) ) {
            $this->loadEagerRelations( [$self], $this->eagerRelations );
        }
    }

    protected function afterFindAll( array $results ): void
    {
        foreach ( $results as $record ) {
            $record->tableSchema->uncastRow( $record );
        }

        if ( !empty( $this->eagerRelations ) && !empty( $results ) ) {
            $this->loadEagerRelations( $results, $this->eagerRelations );
        }
    }

/**
 * Жадная загрузка связей belongsTo / hasOne / hasMany за 1 запрос на каждую связь (без N+1)
 *
 * @param array<int, self> $records
 * @param array<string> $relationNames
 */
    protected function loadEagerRelations(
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

/*
 Как проверить работу with() на ваших таблицах

1. Загрузка связей belongsTo (например, для orders или invoices):php
$orderModel = new MySubModel($this->db, 'orders', $this->schemaManager, $this->relationManager);
$orders     = $orderModel->with(['seller', 'buyer'])->findAll();

foreach ($orders as $order) {
    // Обращаемся напрямую к загруженным объектам компаний без доп. SQL-запросов:
    $sellerName = $order->seller?->name ?? '—';
    $buyerName  = $order->buyer?->name ?? '—';
}
Используйте код с осторожностью.
2. Загрузка обратных связей hasMany (например, для companies):php
$companyModel = new MySubModel($this->db, 'companies', $this->schemaManager, $this->relationManager);
$company      = $companyModel->with(['opf', 'bank_accounts', 'contacts'])->find(1);

echo $company->opf->short_name;          // belongsTo -> __dict_opf
echo count($company->bank_accounts);     // hasMany -> company_bank_accounts
Используйте код с осторожностью.
3. Использование в MySubModelController::index():
Можно автоматически подгружать все belongsTo связи текущей таблицы перед findAll(), чтобы в шаблоне control_form.tpl.html были доступны полные объекты связанных записей, а не только заголовок из getSelectOptions():php
$belongsToNames = array_keys(array_filter(
    $this->relationManager->forTable($this->tableName),
    fn(array $rel): bool => ($rel['type'] ?? '') === 'belongsTo'
));

$rows = $subModel
    ->with($belongsToNames)
    ->applyQuery($_GET, onlyDisplayed: true)
    ->findAll();

*/

    public function reset( bool $include_query_data = true ): static
    {
        if ( $include_query_data ) {
            $this->eagerRelations = [];
        }

        return parent::reset( $include_query_data );
    }

/*
Если не переопределить метод reset() в MySubModel, родительский ActiveRecord::reset() очистит свои внутренние условия (WHERE, ORDER BY, LIMIT), но не знает о нашем новом свойстве $this->eagerRelations. В результате при третьем шаге $orderModel->find(15) по инерции снова выполнит лишние SQL-запросы для загрузки seller и buyer.
*/

}
