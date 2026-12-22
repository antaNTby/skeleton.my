<?php

declare ( strict_types = 1 );

namespace App\Controller;

use Throwable;

class SchemaVisualizerController extends BaseController
{
    /**
     * GET /dev/schema-map
     */
    public function index(): void
    {
        $schemas         = $this->schemaManager->all();
        $controlsCatalog = $this->controlsManager->getCatalog();
        $tables          = [];

        foreach ( $schemas as $tableName => $schema ) {
            $relations = $this->relationManager->forTable( $tableName );
            $fkColumns = [];

            foreach ( $relations as $rel ) {
                if ( ( $rel['type'] ?? '' ) === 'belongsTo' && !empty( $rel['foreign_key'] ) ) {
                    $fkColumns[$rel['foreign_key']] = $rel['source'] ?? 'foreign_key';
                }
            }

            // Карта назначенных типов SmartyControl для колонок таблицы
            $controlsMap = [];
            foreach ( $schema->fields as $field ) {
                $controlsMap[$field] = $this->controlsManager->getControlType( $tableName, $field );
            }

            $tables[$tableName] = [
                'name'         => $tableName,
                'primaryKey'   => $schema->primaryKey,
                'fields'       => $schema->fields,
                'displayedMap' => array_flip( $schema->displayedFields ),
                'filterMap'    => array_flip( $schema->filterFields ),
                'searchMap'    => array_flip( $schema->searchFields ),
                'sortMap'      => array_flip( $schema->sortFields ),
                'notNullMap'   => array_flip( $schema->notNullFields ),
                'requiredMap'  => array_flip( $schema->requiredFields ),
                'controlsMap'  => $controlsMap,
                'fieldTypes'   => $schema->fieldTypes,
                'sqlTypes'     => $schema->sqlTypes,
                'comments'     => $schema->comments,
                'labels'       => $schema->labels,
                'hints'        => $schema->hints,
                'defaults'     => $schema->defaults,
                'fkColumns'    => $fkColumns,
                'hasRelations' => !empty( $relations ),
                'relations'    => $relations,
                'labels'       => $schema->labels,
                'hints'        => $schema->hints,
            ];
        }

        $this->app->renderSmarty( 'dev/schema_map', [
            'pageTitle'       => 'Cхемы полей БД',
            'pageIcon'        => '<i class="bi bi-database"></i>',
            'mermaidCode'     => $this->buildMermaidDiagram( $schemas, $this->relationManager->all() ),

            'tables'          => $tables,
            'totalTables'     => count( $tables ),
            'controlsCatalog' => $controlsCatalog,
            'synced'          => isset( $_GET['synced'] ),
        ] );
    }

    public function update(): void
    {
        $post      = $this->app->request()->data->getData();
        $tableName = trim( (string) ( $post['table'] ?? $post['table_name'] ?? '' ) );

        if ( $tableName === '' || !$this->schemaManager->has( $tableName ) ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => 'Таблица не найдена'], 404 );

            return;
        }

        $displayed = is_array( $post['displayed_fields'] ?? null ) ? $post['displayed_fields'] : [];
        $filter    = is_array( $post['filter_fields'] ?? null ) ? $post['filter_fields'] : [];
        $search    = is_array( $post['search_fields'] ?? null ) ? $post['search_fields'] : [];
        $sort      = is_array( $post['sort_fields'] ?? null ) ? $post['sort_fields'] : [];
        $required  = is_array( $post['required_fields'] ?? null ) ? $post['required_fields'] : [];
        $controls  = is_array( $post['controls'] ?? null ) ? $post['controls'] : [];

// В update(): сохраняем labels и hints в кэш вместе с остальными настройками таблицы
        $labels = is_array( $post['labels'] ?? null ) ? $post['labels'] : [];
        $hints  = is_array( $post['hints'] ?? null ) ? $post['hints'] : [];
        $this->schemaManager->updateLabelsAndHints( $tableName, $labels, $hints );

        try {
            $this->schemaManager->updateFieldSettings(
                tableName: $tableName,
                displayedFields: $displayed,
                filterFields: $filter,
                searchFields: $search,
                sortFields: $sort,
                requiredFields: $required
            );

            $catalog = $this->controlsManager->getCatalog();
            foreach ( $controls as $fieldName => $controlType ) {
                $controlType = (string) $controlType;
                if ( isset( $catalog[$controlType] ) ) {
                    $this->controlsManager->setControlType( $tableName, (string) $fieldName, $controlType );
                }
            }

            $this->respondJsonOrRedirect( [
                'success' => true,
                'message' => "Настройки таблицы «{$tableName}» сохранены",
            ] );
        } catch ( Throwable $e ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }

    public function diagram(): void
    {
        $schemas = $this->schemaManager->all();
        $tables  = [];

        foreach ( $schemas as $tableName => $schema ) {
            $relations = $this->relationManager->forTable( $tableName );
            $fkColumns = [];

            foreach ( $relations as $rel ) {
                if ( ( $rel['type'] ?? '' ) === 'belongsTo' && !empty( $rel['foreign_key'] ) ) {
                    $fkColumns[$rel['foreign_key']] = $rel['source'] ?? 'foreign_key';
                }
            }

// Внутри SchemaVisualizerController::index() при формировании $tables[$tableName]:
            $tables[$tableName] = [
                'name'         => $tableName,
                'primaryKey'   => $schema->primaryKey,
                'fields'       => $schema->fields,
                'displayedMap' => array_flip( $schema->displayedFields ),
                'filterMap'    => array_flip( $schema->filterFields ),
                'searchMap'    => array_flip( $schema->searchFields ),
                'sortMap'      => array_flip( $schema->sortFields ),
                'fieldTypes'   => $schema->fieldTypes,
                'sqlTypes'     => $schema->sqlTypes,
                'fkColumns'    => $fkColumns,
                'hasRelations' => $schema->hasRelations,
                'relations'    => $relations,
            ];

        }
        $this->app->renderSmarty( 'dev/schema_diagram', [
            'pageTitle'   => 'ER-диаграмма базы данных',
            'pageIcon'    => '<i class="bi bi-diagram-3"></i>',
            'mermaidCode' => $this->buildMermaidDiagram( $schemas, $this->relationManager->all() ),
            'tables'      => $tables,
            'totalTables' => count( $tables ),
        ] );

    }

    /**
     * POST /dev/schema-map/save (AJAX + обычный POST)
     */
    public function save(): void
    {
        $post      = $this->app->request()->data->getData();
        $tableName = trim( (string) ( $post['table_name'] ?? '' ) );

        if ( $tableName === '' || !$this->schemaManager->has( $tableName ) ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => 'Таблица не найдена'], 404 );

            return;
        }

        $displayed = is_array( $post['displayed'] ?? null ) ? $post['displayed'] : [];
        $filter    = is_array( $post['filter'] ?? null ) ? $post['filter'] : [];
        $search    = is_array( $post['search'] ?? null ) ? $post['search'] : [];
        $sort      = is_array( $post['sort'] ?? null ) ? $post['sort'] : [];
        $required  = is_array( $post['required'] ?? null ) ? $post['required'] : [];
        $controls  = is_array( $post['controls'] ?? null ) ? $post['controls'] : [];

        try {
            // 1. Обновляем галочки полей (включая required)
            $this->schemaManager->updateFieldSettings(
                tableName: $tableName,
                displayedFields: $displayed,
                filterFields: $filter,
                searchFields: $search,
                sortFields: $sort,
                requiredFields: $required
            );

            // 2. Сохраняем выбранные типы контролов в ControlsManager
            $catalog = $this->controlsManager->getCatalog();
            foreach ( $controls as $fieldName => $controlType ) {
                $controlType = (string) $controlType;
                if ( isset( $catalog[$controlType] ) ) {
                    $this->controlsManager->setControlType( $tableName, (string) $fieldName, $controlType );
                }
            }

            $this->respondJsonOrRedirect( [
                'success' => true,
                'message' => "Настройки таблицы «{$tableName}» сохранены",
            ] );
        } catch ( Throwable $e ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }

    /**
     * POST /dev/schema-map/sync
     */
    public function sync(): void
    {
        $this->schemaManager->syncAllTables( forceRefresh: true, preserveCustom: true );
        $this->controlsManager->syncAll( preserveCustom: true );
        $this->addFlash( 'success', 'Схемы, связи и контролы пересинхронизированы из БД.' );
        $this->app->redirect( '/dev/schema-map?synced=1' );
    }

/**
 * POST /dev/schema-map/sync-table (пересинхронизация одной таблицы из БД)
 */
    public function syncTable(): void
    {
        $post      = $this->app->request()->data->getData();
        $tableName = trim( (string) ( $post['table'] ?? $post['table_name'] ?? '' ) );

        if ( $tableName === '' || !$this->schemaManager->has( $tableName ) ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => 'Таблица не найдена'], 404 );

            return;
        }

        try {
            $this->schemaManager->syncTable( $tableName, preserveCustom: true );
            $this->controlsManager->resetTable( $tableName );

            $this->respondJsonOrRedirect( [
                'success' => true,
                'message' => "Схема и контролы таблицы «{$tableName}» обновлены из БД",
            ] );
        } catch ( Throwable $e ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }

    /**
     * POST /dev/schema-map/clear-cache (ваш исходный метод очистки кэша)
     */
    public function clearSchemasCache(): void
    {
        $this->schemaManager->clearCache();
        $this->controlsManager->resetAll();
        $this->schemaManager->syncAllTables( forceRefresh: true, preserveCustom: false );
        $this->addFlash( 'warning', 'Кэш схем и контролов полностью сброшен и пересобран.' );
        $this->app->redirect( '/dev/schema-map' );
    }

    /**
     * POST /dev/schema-map/reset-controls (сброс контролов одной таблицы)
     */
    public function resetControls(): void
    {
        $post      = $this->app->request()->data->getData();
        $tableName = trim( (string) ( $post['table_name'] ?? '' ) );

        if ( $tableName !== '' && $this->schemaManager->has( $tableName ) ) {
            $this->controlsManager->resetTable( $tableName );
            $this->respondJsonOrRedirect( [
                'success' => true,
                'message' => "Контролы для «{$tableName}» сброшены к автоопределению",
            ] );

            return;
        }

        $this->respondJsonOrRedirect( ['success' => false, 'message' => 'Таблица не указана'], 400 );
    }

    /**
     * Ваш генератор ER-диаграммы Mermaid
     */
    private function buildMermaidDiagram(
        array $schemas,
        array $relations
    ): string {
        $lines = ['erDiagram'];

        foreach ( $schemas as $tableName => $schema ) {
            $lines[] = "    {$tableName} {";
            foreach ( $schema->fields as $field ) {
                $type    = preg_replace( '/[^a-zA-Z0-9_]/', '_', $schema->fieldTypes[$field] ?? 'string' );
                $pk      = ( $field === $schema->primaryKey ) ? ' PK' : '';
                $lines[] = "        {$type} {$field}{$pk}";
            }
            $lines[] = '    }';
        }

        foreach ( $relations as $srcTable => $tableRels ) {
            foreach ( $tableRels as $rel ) {
                if ( ( $rel['type'] ?? '' ) === 'belongsTo' ) {
                    $dstTable = $rel['table'];
                    $fk       = $rel['foreign_key'];
                    $lines[]  = "    {$dstTable} ||--o{ {$srcTable} : \"{$fk}\"";
                }
            }
        }

        return implode( "\n", $lines );
    }

    private function respondJsonOrRedirect(
        array $payload,
        int   $status = 200
    ): void {
        $isAjax = $this->app->request()->ajax
        || str_contains( $_SERVER['HTTP_ACCEPT'] ?? '', 'application/json' );

        if ( $isAjax ) {
            $this->app->json( $payload, $status );

            return;
        }

        if ( !empty( $payload['message'] ) ) {
            $this->addFlash( $payload['success'] ? 'success' : 'danger', $payload['message'] );
        }
        $this->app->redirect( '/dev/schema-map' );
    }

// Новый метод: POST /dev/schema-map/comments-from-db («Прочитать из БД»)
    public function commentsFromDb(): void
    {
        $post      = $this->app->request()->data->getData();
        $tableName = trim( (string) ( $post['table'] ?? '' ) );

        if ( $tableName === '' || !$this->schemaManager->has( $tableName ) ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => 'Таблица не найдена'], 404 );

            return;
        }

        $this->schemaManager->reloadCommentsFromDb( $tableName );
        $this->respondJsonOrRedirect( [
            'success' => true,
            'message' => "Комментарии для «{$tableName}» прочитаны из БД в конфигурацию",
        ] );
    }

// Новый метод: POST /dev/schema-map/comments-to-db («Сохранить в БД»)
    public function commentsToDb(): void
    {
        $post      = $this->app->request()->data->getData();
        $tableName = trim( (string) ( $post['table'] ?? '' ) );

        if ( $tableName === '' || !$this->schemaManager->has( $tableName ) ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => 'Таблица не найдена'], 404 );

            return;
        }

        try {
            // Сначала сохраняем текущие значения из формы в кэш, затем записываем в MySQL
            $labels = is_array( $post['labels'] ?? null ) ? $post['labels'] : [];
            $hints  = is_array( $post['hints'] ?? null ) ? $post['hints'] : [];
            $this->schemaManager->updateLabelsAndHints( $tableName, $labels, $hints );
            $this->schemaManager->pushCommentsToDb( $tableName );

            $this->respondJsonOrRedirect( [
                'success' => true,
                'message' => "Комментарии для «{$tableName}» записаны в структуру БД (ALTER TABLE)",
            ] );
        } catch ( Throwable $e ) {
            $this->respondJsonOrRedirect( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }

}
