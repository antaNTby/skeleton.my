<?php
// app/Controller/SmartyControlController.php
// SmartyControlController.php

declare ( strict_types = 1 );

namespace App\Controller;

use InvalidArgumentException;
use Throwable;

class SmartyControlController extends BaseController
{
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

        // Если колонка имеет тип JSON, а из inline_save пришла строка через запятую (от checkbox_buttons[]) — превращаем в массив
        $fieldType = $schema->fieldTypes[$fieldName] ?? 'string';
        $sqlType   = strtolower( $schema->sqlTypes[$fieldName] ?? '' );
        if ( ( $fieldType === 'json' || str_starts_with( $sqlType, 'json' ) ) && is_string( $value ) ) {
            $trimmed = trim( $value );
            if ( $trimmed === '' ) {
                $value = [];
            } elseif ( !str_starts_with( $trimmed, '[' ) && !str_starts_with( $trimmed, '{' ) ) {
                $value = array_map( 'trim', explode( ',', $trimmed ) );
            }
        }

        try {
            $model  = $this->createModel( $tableName );
            $record = $model->find( $recordId );

            if ( !$record || !$record->isHydrated() ) {
                $this->app->json( ['success' => false, 'message' => "Запись #{$recordId} не найдена"], 404 );

                return;
            }

            // Очищаем и приводим значение одного поля через fill() -> TableSchema::prepareData()
            $cleanData = $model->fill( [$fieldName => $value] )->getData();
            $newValue  = $cleanData[$fieldName] ?? null;

            // Точечно обновляем только одну колонку в БД, не затрагивая остальные поля записи
            $this->db->runQuery(
                "UPDATE `{$tableName}` SET `{$fieldName}` = ? WHERE `{$schema->primaryKey}` = ?",
                [$newValue, $recordId]
            );

            $this->app->json( [
                'success' => true,
                'message' => 'Поле обновлено',
                'value'   => $newValue,
            ] );
        } catch ( InvalidArgumentException $e ) {
            $this->app->json( ['success' => false, 'message' => $e->getMessage()], 422 );
        } catch ( Throwable $e ) {
            $this->app->json( ['success' => false, 'message' => $e->getMessage()], 500 );
        }
    }
}
