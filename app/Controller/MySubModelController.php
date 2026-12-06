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
        $baseUrl     = "/mysubs/{$this->tableName}";

        // 1. Подсчёт общего количества записей по текущим фильтрам
        $countModel = $this->createModel();
        $totalRows  = $countModel
            ->applyQuery( $queryParams, onlyDisplayed: false, applyPagination: false )
            ->count();

        // 2. Инициализация вашего MyPaginator
        $paginator = new \App\Utils\MyPaginator();
        $paginator->setItemCount( $totalRows );

        $rawLimit = $queryParams['limit'] ?? 32; // ваш дефолт 32 из MyPaginator
        if ( $rawLimit === 'all' && $totalRows > 0 ) {
            $paginator->setItemsPerPage( $totalRows );
        } else {
            $paginator->setItemsPerPage( max( 1, (int) $rawLimit ) );
        }

        $paginator->setPage( max( 1, (int) ( $queryParams['page'] ?? 1 ) ) );

        // 3. Выборка записей текущей страницы с учётом offset и length из MyPaginator
        $belongsToNames = array_keys( array_filter(
            $this->relationManager->forTable( $this->tableName ),
            fn( array $rel ): bool => ( $rel['type'] ?? '' ) === 'belongsTo'
        ) );

        $subModel = $this->createModel();
        $schema   = $subModel->schema();

        $rows = $subModel
            ->with( $belongsToNames )
            ->applyQuery(
                queryParams: $queryParams,
                onlyDisplayed: true,
                applyPagination: true,
                offset: $paginator->getOffset(),
                limit: $paginator->getLength()
            )
            ->findAll();

        // 4. Ссылки сортировки (сохраняем filter, search и текущий limit)
        $currentSort = (string) ( $queryParams['sort'] ?? $schema->primaryKey );
        $currentDir  = strtoupper( (string) ( $queryParams['dir'] ?? 'ASC' ) ) === 'DESC' ? 'DESC' : 'ASC';

        $urlBuilder = function ( array $overrideParams ) use ( $baseUrl, $queryParams ): string {
            $merged = array_merge( $queryParams, $overrideParams );
            // Убираем старый параметр dir, если используется direction (или синхронизируем оба)
            if ( isset( $merged['direction'] ) ) {
                $merged['dir'] = $merged['direction'];
                unset( $merged['direction'] );
            }

            return $baseUrl . '?' . http_build_query( $merged );
        };

        $sortUrls = [];
        foreach ( $schema->sortFields as $field ) {
            $nextDir          = ( $currentSort === $field && $currentDir === 'ASC' ) ? 'DESC' : 'ASC';
            $sortUrls[$field] = $urlBuilder( [
                'sort'  => $field,
                'dir'   => $nextDir,
                'page'  => 1,
                'limit' => $rawLimit,
            ] );
        }

        // 5. Получаем готовую структуру пагинатора (с лимитами 8, 16, 32, 64, 128, 256 и "Показать всё")
        $paginatorData = $paginator->render(
            baseUrl: $baseUrl,
            sort: $currentSort,
            direction: $currentDir,
            availableLimits: [],
            urlBuilder: $urlBuilder
        );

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
            'paginator'      => $paginatorData,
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
