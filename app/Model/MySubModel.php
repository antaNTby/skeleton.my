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
    /** Можно задать явно в наследнике, если имя класса не совпадает с таблицей (например, '__dict_banks') */
    protected string $defaultTable = '';

    protected TableSchema $tableSchema;
    protected SchemaManager $schemaManager;
    protected RelationManager $relationManager;

    public function __construct(
                         $databaseConnection,
        ?string          $table_name = null,
        ?SchemaManager   $schemaManager = null,
        ?RelationManager $relationManager = null,
    ) {
        $this->schemaManager   = $schemaManager ?? Flight::make( SchemaManager::class );
        $this->relationManager = $relationManager ?? Flight::make( RelationManager::class );

        $resolvedTable     = $table_name ?? $this->resolveOwnTableName();
        $this->tableSchema = $this->schemaManager->get( $resolvedTable );

        parent::__construct( $databaseConnection, $resolvedTable, [
            'primaryKey' => $this->tableSchema->primaryKey,
            'relations'  => $this->buildActiveRecordRelations( $resolvedTable ),
        ] );
    }

    /**
     * Вычисляет имя таблицы по имени класса (CompanyEmployeesModel -> company_employees)
     */
    protected function resolveOwnTableName(): string
    {
        if ( $this->defaultTable !== '' ) {
            return $this->defaultTable;
        }

        $shortClass = ( new \ReflectionClass( $this ) )->getShortName();
        $baseName   = preg_replace( '/Model$/', '', $shortClass );
        $snakeName  = strtolower( (string) preg_replace( '/(?<!^)[A-Z]/', '_$0', (string) $baseName ) );

        // Если в БД таблица системная с префиксом '__' (например, DictBanksModel -> __dict_banks)
        if ( !$this->schemaManager->has( $snakeName ) && $this->schemaManager->has( '__' . $snakeName ) ) {
            return '__' . $snakeName;
        }

        return $snakeName;
    }

    /**
     * Возвращает имя класса кастомной модели для таблицы (если существует) или MySubModel::class
     *
     * @return class-string<self>
     */
    public static function resolveModelClass( string $tableName ): string
    {
        $cleanName  = ltrim( $tableName, '_' );
        $studlyName = str_replace( ' ', '', ucwords( str_replace( '_', ' ', $cleanName ) ) );
        $modelClass = __NAMESPACE__ . '\\' . $studlyName . 'Model';

        if ( class_exists( $modelClass ) && is_subclass_of( $modelClass, self::class ) ) {
            return $modelClass;
        }

        return self::class;
    }

    /**
     * Фабричный метод: создаёт кастомную модель, если она есть, иначе базовый MySubModel
     */
    public static function forTable(
                         $databaseConnection,
        string           $tableName,
        ?SchemaManager   $schemaManager = null,
        ?RelationManager $relationManager = null,
    ): self {
        $modelClass = self::resolveModelClass( $tableName );

        return new $modelClass(
            $databaseConnection,
            $tableName,
            $schemaManager,
            $relationManager
        );
    }

    public function schema(): TableSchema
    {
        return $this->tableSchema;
    }

    public function createRelatedModel( string $targetTable ): self
    {
        return self::forTable(
            $this->databaseConnection,
            $targetTable,
            $this->schemaManager,
            $this->relationManager
        );
    }

    /**
     * Список связей для жадной загрузки на странице редактирования (переопределяется в наследниках)
     *
     * @return array<string>
     */
    public function getEditRelations(): array
    {
        return [];
    }

    /**
     * Переопределения настроек контролов формы для конкретных полей (переопределяется в наследниках)
     *
     * @return array<string, array>
     */
    public function getFieldOverrides(): array
    {
        return [];
    }

    public function fill( array $rawData ): static
    {
        foreach ( ['unp', 'okpo'] as $codeField ) {
            if ( array_key_exists( $codeField, $rawData ) && $rawData[$codeField] !== null ) {
                $digits              = preg_replace( '/\D/', '', (string) $rawData[$codeField] );
                $rawData[$codeField] = $digits !== '' ? $digits : null;
            }
        }

        $cleanData = $this->tableSchema->prepareData( $rawData );
        unset( $cleanData[$this->tableSchema->primaryKey] );

        return $this->copyFrom( $cleanData );
    }

    public function applyQuery(
        array $queryParams = [],
        bool  $onlyDisplayed = true,
        bool  $applyPagination = true,
        ?int  $offset = null,
        ?int  $limit = null
    ): static {
        $schema = $this->tableSchema;
        $pk     = $schema->primaryKey;

        if ( $applyPagination && $onlyDisplayed && !empty( $schema->displayedFields ) ) {
            $cols = $schema->displayedFields;
            if ( !in_array( $pk, $cols, true ) ) {
                array_unshift( $cols, $pk );
            }

            // Если в ActiveRecord заказан ->with([...]), гарантируем наличие их foreign_key в SELECT
            foreach ( $this->withRelations ?? [] as $relName ) {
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

        $filters = is_array( $queryParams['filter'] ?? null ) ? $queryParams['filter'] : [];
        foreach ( $filters as $field => $value ) {
            if ( $value === '' || $value === null || !in_array( $field, $schema->filterFields, true ) ) {
                continue;
            }
            $this->eq( $field, $value );
        }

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

        if ( $applyPagination ) {
            $sortCol = (string) ( $queryParams['sort'] ?? $pk );
            $dir     = strtoupper( (string) ( $queryParams['dir'] ?? 'ASC' ) ) === 'DESC' ? 'DESC' : 'ASC';

            if ( !in_array( $sortCol, $schema->sortFields, true ) ) {
                $sortCol = $pk;
            }
            $this->orderByColumn( $sortCol, $dir );

            if ( $offset !== null && $limit !== null ) {
                $this->limit( $offset, $limit );
            } elseif ( ( $queryParams['limit'] ?? '' ) !== 'all' ) {
                $page      = max( 1, (int) ( $queryParams['page'] ?? 1 ) );
                $calcLimit = max( 1, min( 200, (int) ( $queryParams['limit'] ?? 32 ) ) );
                $this->limit( ( $page - 1 ) * $calcLimit, $calcLimit );
            }
        }

        return $this;
    }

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

    protected function afterFind( self $self ): void
    {
        $self->tableSchema->uncastRow( $self );
    }

    protected function afterFindAll( array $results ): void
    {
        foreach ( $results as $record ) {
            $record->tableSchema->uncastRow( $record );
        }
    }

    /**
     * Регистрирует связи в штатном формате flight\ActiveRecord для всех таблиц,
     * у которых есть реальный класс модели
     */
    private function buildActiveRecordRelations( string $tableName ): array
    {
        $arRelations = [];

        foreach ( $this->relationManager->forTable( $tableName ) as $relName => $rel ) {
            $targetClass = self::resolveModelClass( $rel['table'] );

            // Штатный ActiveRecord может инстанцировать только конкретный класс модели (new TargetModel($db))
            if ( $targetClass === self::class ) {
                continue;
            }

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
                $targetClass,
                $rel['foreign_key'],
            ];
        }

        return $arRelations;
    }
}
