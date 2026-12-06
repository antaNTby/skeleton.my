<?php

declare ( strict_types = 1 );

namespace App\Controller;

use App\Utils\Schema\RelationManager;
use App\Utils\Schema\SchemaManager;
use Flight;
use flight\database\SimplePdo;
use flight\Engine;

abstract class BaseController
{
    protected SimplePdo $db;
    protected SchemaManager $schemaManager;
    protected RelationManager $relationManager;

    public function __construct(
        protected readonly Engine $app,
    ) {
        $container             = $this->app->get( 'container' );
        $this->db              = $container->get( SimplePdo::class );
        $this->schemaManager   = $container->get( SchemaManager::class );
        $this->relationManager = $container->get( RelationManager::class );
    }
}
