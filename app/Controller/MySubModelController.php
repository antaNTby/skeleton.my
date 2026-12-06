<?php

declare ( strict_types = 1 );

namespace App\Controller;

use App\Model\MySubModel;
use App\Utils\Schema\RelationManager;
use App\Utils\Schema\SchemaManager;
use App\Utils\Schema\SmartyControl;
use flight\database\SimplePdo;
use flight\Engine;
use Throwable;

class MySubModelController
{
    private string $tableName = '';

    public function __construct(
        private readonly Engine          $app,
        private readonly SimplePdo       $db,
        private readonly SchemaManager   $schemaManager,
        private readonly RelationManager $relationManager,
    ) {
    }

    /**
     * Список записей: GET /mysubs/@table
     */

    public function index( string $table ): void
    {
        $this->initTable( $table );

        $queryParams = $this->app->request()->query->getData();
        $page        = max( 1, (int) ( $queryParams['page'] ?? 1 ) );
        $limit       = max( 1, min( 200, (int) ( $queryParams['limit'] ?? 20 ) ) );

        // 1. Подсчёт общего количества записей с учётом фильтров и поиска
        $countModel = $this->createModel();
        $totalRows  = $countModel
            ->applyQuery( $queryParams, onlyDisplayed: false, applyPagination: false )
            ->count();

        $totalPages = max( 1, (int) ceil( $totalRows / $limit ) );
        if ( $page > $totalPages ) {
            $page                = $totalPages;
            $queryParams['page'] = $page;
        }

        // 2. Выборка текущей страницы с подгрузкой belongsTo связей
        $belongsToNames = array_keys( array_filter(
            $this->relationManager->forTable( $this->tableName ),
            fn( array $rel ): bool => ( $rel['type'] ?? '' ) === 'belongsTo'
        ) );

        $subModel = $this->createModel();
        $schema   = $subModel->schema();

        $rows = $subModel
            ->with( $belongsToNames )
            ->applyQuery( $queryParams, onlyDisplayed: true, applyPagination: true )
            ->findAll();

        // 3. Готовим ссылки для сортировки (с сохранением filter, search, limit и сбросом page на 1)
        $baseUrl     = "/mysubs/{$this->tableName}";
        $currentSort = (string) ( $queryParams['sort'] ?? $schema->primaryKey );
        $currentDir  = strtoupper( (string) ( $queryParams['dir'] ?? 'ASC' ) ) === 'DESC' ? 'DESC' : 'ASC';

        $sortUrls = [];
        foreach ( $schema->sortFields as $field ) {
            $nextDir = ( $currentSort === $field && $currentDir === 'ASC' ) ? 'DESC' : 'ASC';
            $params  = array_merge( $queryParams, [
                'sort' => $field,
                'dir'  => $nextDir,
                'page' => 1,
            ] );
            $sortUrls[$field] = $baseUrl . '?' . http_build_query( $params );
        }

        // 4. Готовим ссылки для страниц пагинации (окно +-2 страницы вокруг текущей)
        $pageUrls  = [];
        $startPage = max( 1, $page - 2 );
        $endPage   = min( $totalPages, $page + 2 );

        for ( $p = $startPage; $p <= $endPage; $p++ ) {
            $pageUrls[$p] = $baseUrl . '?' . http_build_query( array_merge( $queryParams, ['page' => $p] ) );
        }

        $pagination = [
            'page'       => $page,
            'limit'      => $limit,
            'totalRows'  => $totalRows,
            'totalPages' => $totalPages,
            'prevUrl'    => $page > 1 ? $baseUrl . '?' . http_build_query( array_merge( $queryParams, ['page' => $page - 1] ) ) : null,
            'nextUrl'    => $page < $totalPages ? $baseUrl . '?' . http_build_query( array_merge( $queryParams, ['page' => $page + 1] ) ) : null,
            'firstUrl'   => $startPage > 1 ? $baseUrl . '?' . http_build_query( array_merge( $queryParams, ['page' => 1] ) ) : null,
            'lastUrl'    => $endPage < $totalPages ? $baseUrl . '?' . http_build_query( array_merge( $queryParams, ['page' => $totalPages] ) ) : null,
            'pages'      => $pageUrls,
        ];

        $activeFilters  = is_array( $queryParams['filter'] ?? null ) ? $queryParams['filter'] : [];
        $relationLabels = $subModel->getSelectOptions();
        $filterControls = SmartyControl::forFilters( $schema, $activeFilters, $relationLabels, $this->relationManager );

        $this->_render( 'control_form', [
            'pageTitle'      => ucfirst( $this->tableName ),
            'tableName'      => $this->tableName,
            'baseUrl'        => $baseUrl,
            'schema'         => $schema,
            'rows'           => $rows,
            'totalRows'      => $totalRows,
            'filterControls' => $filterControls,
            'relationLabels' => $relationLabels,
            'queryParams'    => $queryParams,
            'sortUrls'       => $sortUrls,
            'pagination'     => $pagination,
        ] );
    }

    public function index_OLD( string $table ): void
    {
        $this->initTable( $table );

        $subModel = $this->createModel();
        $schema   = $subModel->schema();

        // Подгружаем все belongsTo связи текущей таблицы (для доступа к объектам связей в шаблоне)
        $belongsToNames = array_keys( array_filter(
            $this->relationManager->forTable( $this->tableName ),
            fn( array $rel ): bool => ( $rel['type'] ?? '' ) === 'belongsTo'
        ) );

        $queryParams = $this->app->request()->query->getData();

        $rows = $subModel
            ->with( $belongsToNames )
            ->applyQuery( $queryParams, onlyDisplayed: true )
            ->findAll();

        $activeFilters  = is_array( $queryParams['filter'] ?? null ) ? $queryParams['filter'] : [];
        $relationLabels = $subModel->getSelectOptions();
        $filterControls = SmartyControl::forFilters( $schema, $activeFilters, $relationLabels, $this->relationManager );

        $this->_render( 'control_form', [
            'pageTitle' => ucfirst( $this->tableName ),
            'tableName' => $this->tableName,
            'baseUrl'   => "/mysubs/{$this->tableName}",
            'schema'         => $schema,
            'rows'           => $rows,
            'totalRows'      => count( $rows ),
            'filterControls' => $filterControls,
            'relationLabels' => $relationLabels,
            'queryParams'    => $queryParams,
        ] );
    }

    /**
     * Форма создания записи: GET /mysubs/@table/create
     */
    public function create( string $table ): void
    {
        $this->initTable( $table );

        $subModel      = $this->createModel();
        $selectOptions = $subModel->getSelectOptions();
        $controls      = SmartyControl::forTable(
            tableName: $this->tableName,
            rowData: [],
            selectOptions: $selectOptions
        );

        $this->_render( 'form', [
            'tableName' => $this->tableName,
            'isEdit'    => false,
            'recordId'  => null,
            'row'       => [],
            'controls'  => $controls,
            'actionUrl' => "/mysubs/{$this->tableName}/store",
            'backUrl' => "/mysubs/{$this->tableName}",
            'errors' => [],
        ] );
    }

    /**
     * Сохранение новой записи: POST /mysubs/@table/store
     */
    public function store( string $table ): void
    {
        $this->initTable( $table );

        $postData = $this->app->request()->data->getData();
        $subModel = $this->createModel();

        try {
            $subModel->fill( $postData )->insert();

            $pkName   = $subModel->schema()->primaryKey;
            $newId    = $subModel->$pkName ?? null;
            $saveMode = (string) ( $postData['save_mode'] ?? 'exit' );

            if ( $saveMode === 'stay' && $newId !== null ) {
                $this->app->redirect( "/mysubs/{$this->tableName}/edit/{$newId}" );

                return;
            }

            $this->app->redirect( "/mysubs/{$this->tableName}" );
        } catch ( Throwable $e ) {
            $selectOptions = $subModel->getSelectOptions();
            $controls      = SmartyControl::forTable(
                tableName: $this->tableName,
                rowData: $postData,
                selectOptions: $selectOptions
            );

            $this->_render( 'form', [
                'tableName' => $this->tableName,
                'isEdit'    => false,
                'recordId'  => null,
                'row'       => $postData,
                'controls'  => $controls,
                'actionUrl' => "/mysubs/{$this->tableName}/store",
                'backUrl' => "/mysubs/{$this->tableName}",
                'errors' => [$e->getMessage()],
            ] );
        }
    }

    /**
     * Форма редактирования записи: GET /mysubs/@table/edit/@id
     */
    public function edit(
        string $table,
        string $id
    ): void {
        $this->initTable( $table );

        $subModel = $this->createModel();
        $record   = $subModel->find( $id );

        if ( !$record || !$record->isHydrated() ) {
            $this->app->notFound();

            return;
        }

        $selectOptions = $subModel->getSelectOptions();
        $controls      = SmartyControl::forTable(
            tableName: $this->tableName,
            rowData: $record,
            selectOptions: $selectOptions
        );

        $this->_render( 'form', [
            'tableName' => $this->tableName,
            'isEdit'    => true,
            'recordId'  => $id,
            'row'       => $record->getData(),
            'controls'  => $controls,
            'actionUrl' => "/mysubs/{$this->tableName}/update/{$id}",
            'backUrl' => "/mysubs/{$this->tableName}",
            'errors' => [],
        ] );
    }

    /**
     * Обновление существующей записи: POST /mysubs/@table/update/@id
     */
    public function update(
        string $table,
        string $id
    ): void {
        $this->initTable( $table );

        $subModel = $this->createModel();
        $record   = $subModel->find( $id );

        if ( !$record || !$record->isHydrated() ) {
            $this->app->notFound();

            return;
        }

        $postData = $this->app->request()->data->getData();

        try {
            $record->fill( $postData )->update();

            $saveMode = (string) ( $postData['save_mode'] ?? 'exit' );
            if ( $saveMode === 'stay' ) {
                $this->app->redirect( "/mysubs/{$this->tableName}/edit/{$id}" );

                return;
            }

            $this->app->redirect( "/mysubs/{$this->tableName}" );
        } catch ( Throwable $e ) {
            $selectOptions = $subModel->getSelectOptions();
            $controls      = SmartyControl::forTable(
                tableName: $this->tableName,
                rowData: array_merge( $record->getData(), $postData ),
                selectOptions: $selectOptions
            );

            $this->_render( 'form', [
                'tableName' => $this->tableName,
                'isEdit'    => true,
                'recordId'  => $id,
                'row'       => $record->getData(),
                'controls'  => $controls,
                'actionUrl' => "/mysubs/{$this->tableName}/update/{$id}",
                'backUrl' => "/mysubs/{$this->tableName}",
                'errors' => [$e->getMessage()],
            ] );
        }
    }

    /**
     * Удаление записи: POST /mysubs/@table/delete/@id
     */
    public function delete(
        string $table,
        string $id
    ): void {
        $this->initTable( $table );

        $subModel = $this->createModel();
        $record   = $subModel->find( $id );

        if ( $record && $record->isHydrated() ) {
            $record->delete();
        }

        $this->app->redirect( "/mysubs/{$this->tableName}" );
    }

    /**
     * Валидация имени таблицы по белому списку SchemaManager
     */
    private function initTable( string $table ): void
    {
        if ( !$this->schemaManager->has( $table ) ) {
            $this->app->notFound();
            exit;
        }

        $this->tableName = $table;
    }

    private function createModel(): MySubModel
    {
        return new MySubModel(
            $this->db,
            $this->tableName,
            $this->schemaManager,
            $this->relationManager
        );
    }

    /**
     * Рендеринг индивидуального шаблона таблицы или fallback на MySubs/default/{method}
     */
    private function _render(
        string $method = 'index',
        array  $data = []
    ): void {
        $templateName = 'MySubs/' . $this->tableName . '/' . $method;
        $templatePath = str_replace(
            ['/', '\\'],
            DIRECTORY_SEPARATOR,
            TEMPLATE_DIR . DIRECTORY_SEPARATOR . $templateName . '.tpl.html'
        );

        if ( !is_file( $templatePath ) ) {
            $templateName = 'MySubs/default/' . $method;
        }

        $this->app->renderSmarty( $templateName, ['template_data' => $data] );
    }
}
