<?php

declare ( strict_types = 1 );

namespace App\Controller;

use Throwable;

class RelationVisualizerController extends BaseController
{
    /**
     * GET /dev/relations
     */
    public function index(): void
    {
        $schemas      = $this->schemaManager->all();
        $tablesMeta   = [];
        $allRelations = [];

        foreach ( $schemas as $tableName => $schema ) {
            $tablesMeta[$tableName] = [
                'name'       => $tableName,
                'primaryKey' => $schema->primaryKey,
                'fields'     => $schema->fields,
                'comments'   => $schema->comments,
            ];

            $rels = $this->relationManager->forTable( $tableName );
            if ( !empty( $rels ) ) {
                $allRelations[$tableName] = $rels;
            }
        }

        $this->app->renderSmarty( 'dev/relations_map', [
            'pageTitle'    => 'Управление связями БД',
            'pageIcon'     => '<i class="bi bi-link"></i>',
            'tablesMeta'   => $tablesMeta,
            'tablesJson'   => json_encode( $tablesMeta, JSON_UNESCAPED_UNICODE ),
            'allRelations' => $allRelations,
            'synced'       => isset( $_GET['synced'] ),
        ] );
    }

    /**
     * POST /dev/relations/save
     */
    public function save(): void
    {
        $post        = $this->app->request()->data->getData();
        $sourceTable = trim( (string) ( $post['source_table'] ?? '' ) );
        $oldName     = trim( (string) ( $post['old_name'] ?? '' ) );
        $relName     = trim( (string) ( $post['relation_name'] ?? '' ) );
        $type        = trim( (string) ( $post['type'] ?? 'belongsTo' ) );
        $targetTable = trim( (string) ( $post['table'] ?? '' ) );
        $foreignKey  = trim( (string) ( $post['foreign_key'] ?? '' ) );
        $ownerKey    = trim( (string) ( $post['owner_key'] ?? 'id' ) );
        $displayFld  = trim( (string) ( $post['display_field'] ?? '' ) );
        $sourceType  = trim( (string) ( $post['source'] ?? 'manual' ) );

        if (
            $sourceTable === '' || $relName === '' || $targetTable === '' || $foreignKey === ''
            || !$this->schemaManager->has( $sourceTable ) || !$this->schemaManager->has( $targetTable )
        ) {
            $this->jsonResponse( ['success' => false, 'message' => 'Заполните все обязательные поля и проверьте имена таблиц'], 400 );

            return;
        }

        if ( !preg_match( '/^[a-zA-Z0-9_]+$/', $relName ) ) {
            $this->jsonResponse( ['success' => false, 'message' => 'Имя связи должно содержать только латиницу, цифры и _'], 400 );

            return;
        }

        $config = [
            'type'        => in_array( $type, ['belongsTo', 'hasMany', 'hasOne'], true ) ? $type : 'belongsTo',
            'source'      => $sourceType,
            'table'       => $targetTable,
            'foreign_key' => $foreignKey,
            'owner_key'   => $ownerKey !== '' ? $ownerKey : 'id',
        ];

        if ( $config['type'] === 'belongsTo' && $displayFld !== '' ) {
            $config['display_field'] = $displayFld;
        }

        try {
            $this->relationManager->saveRelation(
                sourceTable: $sourceTable,
                relationName: $relName,
                config: $config,
                oldRelationName: $oldName !== '' ? $oldName : null
            );

            // Обновляем флаг hasRelations в кэше схемы таблицы
            $this->schemaManager->syncTable( $sourceTable, preserveCustom: true );

            $this->jsonResponse( ['success' => true, 'message' => "Связь «{$relName}» сохранена"] );
        } catch ( Throwable $e ) {
            $this->jsonResponse( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }

    /**
     * POST /dev/relations/delete
     */
    public function delete(): void
    {
        $post        = $this->app->request()->data->getData();
        $sourceTable = trim( (string) ( $post['source_table'] ?? '' ) );
        $relName     = trim( (string) ( $post['relation_name'] ?? '' ) );

        if ( $sourceTable === '' || $relName === '' ) {
            $this->jsonResponse( ['success' => false, 'message' => 'Не указана таблица или имя связи'], 400 );

            return;
        }

        try {
            $this->relationManager->deleteRelation( $sourceTable, $relName );
            if ( $this->schemaManager->has( $sourceTable ) ) {
                $this->schemaManager->syncTable( $sourceTable, preserveCustom: true );
            }

            $this->jsonResponse( ['success' => true, 'message' => "Связь «{$relName}» удалена"] );
        } catch ( Throwable $e ) {
            $this->jsonResponse( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }

    /**
     * POST /dev/relations/sync
     */
    public function sync(): void
    {
        $this->relationManager->syncAll( preserveCustom: true );
        $this->schemaManager->syncAllTables( forceRefresh: true, preserveCustom: true );
        $this->app->redirect( '/dev/relations?synced=1' );
    }

    private function jsonResponse(
        array $payload,
        int   $status = 200
    ): void {
        $isAjax = $this->app->request()->ajax
        || str_contains( $_SERVER['HTTP_ACCEPT'] ?? '', 'application/json' );

        if ( $isAjax ) {
            $this->app->json( $payload, $status );

            return;
        }

        $this->app->redirect( '/dev/relations' );
    }
}
