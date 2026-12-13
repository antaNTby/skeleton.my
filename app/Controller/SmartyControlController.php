<?php
// SmartyControlController.php

declare ( strict_types = 1 );

namespace App\Controller;

use Throwable;

class SmartyControlController extends BaseController
{
    /**
     * POST /api/control/save
     */
    public function saveField(): void
    {
        $post      = $this->app->request()->data->getData();
        $tableName = trim( (string) ( $post['table'] ?? '' ) );
        $recordId  = trim( (string) ( $post['record_id'] ?? '' ) );
        $fieldName = trim( (string) ( $post['field'] ?? '' ) );
        $value     = $post['value'] ?? null;

        if ( $tableName === '' || $recordId === '' || $fieldName === '' ) {
            $this->app->json( ['success' => false, 'message' => 'Не переданы обязательные параметры'], 400 );

            return;
        }

        if ( !$this->schemaManager->has( $tableName ) ) {
            $this->app->json( ['success' => false, 'message' => "Таблица «{$tableName}» не найдена"], 404 );

            return;
        }

        $schema = $this->schemaManager->get( $tableName );
        if ( !in_array( $fieldName, $schema->fields, true ) || $fieldName === $schema->primaryKey ) {
            $this->app->json( ['success' => false, 'message' => "Поле «{$fieldName}» недоступно для изменения"], 403 );

            return;
        }

        try {
            $model  = $this->createModel( $tableName );
            $record = $model->find( $recordId );

            if ( !$record || !$record->isHydrated() ) {
                $this->app->json( ['success' => false, 'message' => "Запись #{$recordId} не найдена"], 404 );

                return;
            }

            // Пропускаем через fill(), чтобы сработали очистка УНП, кастинг типов и валидация
            $record->fill( [$fieldName => $value] )->update();

            $this->app->json( [
                'success' => true,
                'message' => 'Поле обновлено',
                'value'   => $record->$fieldName,
            ] );
        } catch ( Throwable $e ) {
            $this->app->json( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }
}
