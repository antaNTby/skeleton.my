<?php

declare ( strict_types = 1 );

namespace App\Controller;

use App\Model\MySubModel;
use App\Utils\Schema\ControlsManager;
use App\Utils\Schema\RelationManager;
use App\Utils\Schema\SchemaManager;
use Flight;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

abstract class BaseController
{
    protected Session $session;
    protected SimplePdo $db;
    protected SchemaManager $schemaManager;
    protected RelationManager $relationManager;
    protected string $tableName = '';

    public const PATH = 'MySubs/';

    protected ControlsManager $controlsManager;

    public function __construct(
        protected readonly Engine $app,
    ) {
        $container             = $this->app->get( 'container' );
        $this->db              = $container->get( SimplePdo::class );
        $this->schemaManager   = $container->get( SchemaManager::class );
        $this->relationManager = $container->get( RelationManager::class );
        $this->controlsManager = $container->get( ControlsManager::class );
        $this->session         = $container->get( Session::class );
    }

    /**
     * Рендеринг индивидуального шаблона таблицы или fallback на MySubs/default/{method}
     */
    protected function _render(
        string $method = 'index',
        array  $data = []
    ): void {
        $templateName = self::PATH . $this->tableName . '/' . $method;
        $templatePath = str_replace(
            ['/', '\\'],
            DIRECTORY_SEPARATOR,
            TEMPLATE_DIR . DIRECTORY_SEPARATOR . $templateName . '.tpl.html'
        );

        if ( !is_file( $templatePath ) ) {
            $templateName = self::PATH . 'default/' . $method;
        }

        $this->app->renderSmarty( $templateName, ['template_data' => $data] );
    }

    /**
     * Валидация имени таблицы по белому списку SchemaManager
     */
    protected function initTable( string $table ): void
    {
        if ( !$this->schemaManager->has( $table ) ) {
            $this->app->notFound();
            exit;
        }

        $this->tableName = $table;
    }

    protected function createModel( ?string $tableName = null ): MySubModel
    {
        return MySubModel::forTable(
            $this->db,
            $tableName ?? $this->tableName,
            $this->schemaManager,
            $this->relationManager
        );
    }

    protected function addFlash(
        string $type,
        string $message
    ): void {
        $flashes   = (array) $this->session->get( 'flash_messages', [] );
        $flashes[] = [
            'type'    => $type,
            'message' => $message,
        ];
        $this->session->set( 'flash_messages', $flashes );
    }

}
