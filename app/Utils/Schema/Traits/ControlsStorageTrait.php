<?php
// ControlsStorageTrait.php

declare ( strict_types = 1 );

namespace App\Utils\Schema\Traits;

use RuntimeException;

trait ControlsStorageTrait
{
    /**
     * Получить назначенный тип контрола для конкретного поля таблицы
     */
    public function getControlType(
        string $tableName,
        string $fieldName
    ): string {
        $this->ensureLoaded();

        if ( isset( $this->controlsMap[$tableName][$fieldName] ) ) {
            return $this->controlsMap[$tableName][$fieldName];
        }

        // Если поле новое и его ещё нет в кэше — определяем автоматически
        $schema = $this->schemaManager->get( $tableName );

        return $this->detectControlType( $schema, $fieldName );
    }

    /**
     * Вручную назначить тип контрола для поля и сохранить в кэш
     */
    public function setControlType(
        string $tableName,
        string $fieldName,
        string $controlType
    ): void {
        $catalog = $this->getCatalog();
        if ( !isset( $catalog[$controlType] ) ) {
            throw new RuntimeException( "Неизвестный или отсутствующий на диске тип контрола: {$controlType}" );
        }

        $this->ensureLoaded();
        $this->controlsMap[$tableName][$fieldName] = $controlType;
        $this->saveControlsToCache();
    }

    protected function ensureLoaded(): void
    {
        if ( $this->controlsMap !== null ) {
            return;
        }

        $cached = $this->loadControlsFromCache();
        if ( $cached === null && $this->autoSync ) {
            $this->syncAll( preserveCustom: true );

            return;
        }

        $this->controlsMap = $cached ?? [];
    }

    protected function getControlsCachePath(): string
    {
        return rtrim( $this->cacheDir, '/\\' ) . DIRECTORY_SEPARATOR . 'controls_map.php';
    }

    protected function loadControlsFromCache(): ?array
    {
        $path = $this->getControlsCachePath();
        if ( !is_file( $path ) ) {
            return null;
        }

        $data = require $path;

        return is_array( $data ) ? $data : null;
    }

    protected function saveControlsToCache(): void
    {
        if ( !is_dir( $this->cacheDir ) && !mkdir( $this->cacheDir, 0775, true ) && !is_dir( $this->cacheDir ) ) {
            throw new RuntimeException( "Cannot create controls cache directory: {$this->cacheDir}" );
        }

        $data = $this->controlsMap ?? [];
        ksort( $data );

        $path    = $this->getControlsCachePath();
        $export  = var_export( $data, true );
        $content = "<?php\n// Auto-generated SmartyControls mapping\nreturn {$export};\n";

        file_put_contents( $path, $content, LOCK_EX );

        if ( function_exists( 'opcache_invalidate' ) ) {
            opcache_invalidate( $path, true );
        }
    }
}
