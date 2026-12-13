<?php

declare ( strict_types = 1 );

namespace App\Controller;

use App\Utils\Schema\ControlsManager;
use App\Utils\Schema\RelationManager;
use App\Utils\Schema\SchemaManager;
// use App\Utils\Schema\SmartyControl;
use flight\database\SimplePdo;
use flight\Engine;
use Throwable;

class MySubModelController extends BaseController
{

    public const PATH = 'MySubs/';

    /**
     * Список записей: GET /mysubs/@table
     */
    public function index( string $table ): void
    {
        $this->initTable( $table );

        $queryParams = $this->app->request()->query->getData();
        $baseUrl     = '/' . self::PATH . "{$this->tableName}";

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
        // ->with( $belongsToNames )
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
        $filterControls = $this->controlsManager->buildForFilters( $schema, $activeFilters, $relationLabels );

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

##

/**
 * Форма создания записи: GET /mysubs/@table/create
 */
    public function create( string $table ): void
    {
        $this->initTable( $table );

        $queryParams   = $this->app->request()->query->getData();
        $backUrl       = $this->resolveBackUrl( $queryParams['return_url'] ?? null );
        $subModel      = $this->createModel();
        $selectOptions = $subModel->getSelectOptions();

        // Берём только те GET-параметры, которые совпадают с реальными полями таблицы (например, company_id)
        $prefillData = array_intersect_key( $queryParams, array_flip( $subModel->schema()->fields ) );

        $controls = $this->controlsManager->buildForTable(
            tableName: $this->tableName,
            rowData: $prefillData,
            selectOptions: $selectOptions,
            fieldOverrides: $subModel->getFieldOverrides()
        );

        $this->_render( 'form', [
            'tableName' => $this->tableName,
            'isEdit'    => false,
            'recordId'  => null,
            'record'    => null,
            'row'       => $prefillData,
            'controls'  => $controls,
            'actionUrl' => '/' . self::PATH . "{$this->tableName}/store",
            'backUrl'   => $backUrl,
            'returnUrl' => $backUrl,
            'errors'    => [],
        ] );
    }

/**
 * Сохранение новой записи: POST /mysubs/@table/store
 */
    public function store( string $table ): void
    {
        $this->initTable( $table );

        $postData = $this->app->request()->data->getData();
        $backUrl  = $this->resolveBackUrl( $postData['return_url'] ?? null );
        $subModel = $this->createModel();

        try {
            $subModel->fill( $postData )->insert();

            $pkName   = $subModel->schema()->primaryKey;
            $newId    = $subModel->$pkName ?? null;
            $saveMode = (string) ( $postData['save_mode'] ?? 'exit' );

            if ( $saveMode === 'stay' && $newId !== null ) {
                $editUrl = '/' . self::PATH . "{$this->tableName}/edit/{$newId}";
                if ( $backUrl !== '/' . self::PATH . "{$this->tableName}" ) {
                    $editUrl .= '?return_url=' . rawurlencode( $backUrl );
                }
                $this->addFlash( 'success', "Запись #{$newId} успешно создана." );
                $this->app->redirect( $editUrl );

                return;
            }

            $this->addFlash( 'success', "Запись #{$newId} успешно создана." );
            $this->app->redirect( $backUrl );
        } catch ( Throwable $e ) {
            $selectOptions = $subModel->getSelectOptions();
            $controls      = $this->controlsManager->buildForTable(
                tableName: $this->tableName,
                rowData: $postData,
                selectOptions: $selectOptions,
                fieldOverrides: $subModel->getFieldOverrides()
            );

            $this->_render( 'form', [
                'tableName' => $this->tableName,
                'isEdit'    => false,
                'recordId'  => null,
                'record'    => null,
                'row'       => $postData,
                'controls'  => $controls,
                'actionUrl' => '/' . self::PATH . "{$this->tableName}/store",
                'backUrl'   => $backUrl,
                'returnUrl' => $backUrl,
                'errors'    => [$e->getMessage()],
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

        $queryParams = $this->app->request()->query->getData();
        $backUrl     = $this->resolveBackUrl( $queryParams['return_url'] ?? null );

        $subModel  = $this->createModel();
        $relations = $subModel->getEditRelations();
        $record    = !empty( $relations ) ? $subModel->with( $relations )->find( $id ) : $subModel->find( $id );

        if ( !$record || !$record->isHydrated() ) {
            $this->app->notFound();

            return;
        }

        $selectOptions = $subModel->getSelectOptions();
        $controls      = $this->controlsManager->buildForTable(
            tableName: $this->tableName,
            rowData: $record,
            selectOptions: $selectOptions,
            fieldOverrides: $subModel->getFieldOverrides(),
            defaultInlineSave: true
        );

        $this->_render( 'form', [
            'tableName' => $this->tableName,
            'isEdit'    => true,
            'recordId'  => $id,
            'record'    => $record,
            'row'       => $record->getData(),
            'controls'  => $controls,
            'actionUrl' => '/' . self::PATH . "{$this->tableName}/update/{$id}",
            'backUrl'   => $backUrl,
            'returnUrl' => $backUrl,
            'errors'    => [],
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
        $backUrl  = $this->resolveBackUrl( $postData['return_url'] ?? null );

        try {
            $record->fill( $postData )->update();

            $saveMode = (string) ( $postData['save_mode'] ?? 'exit' );
            if ( $saveMode === 'stay' ) {
                $editUrl = '/' . self::PATH . "{$this->tableName}/edit/{$id}";
                if ( $backUrl !== '/' . self::PATH . "{$this->tableName}" ) {
                    $editUrl .= '?return_url=' . rawurlencode( $backUrl );
                }
                $this->addFlash( 'success', "Изменения в записи #{$id} сохранены." );
                $this->app->redirect( $editUrl );

                return;
            }

            $this->addFlash( 'success', "Изменения в записи #{$id} сохранены." );
            $this->app->redirect( $backUrl );
        } catch ( Throwable $e ) {
            $selectOptions = $subModel->getSelectOptions();
            $controls      = $this->controlsManager->buildForTable(
                tableName: $this->tableName,
                rowData: array_merge( $record->getData(), $postData ),
                selectOptions: $selectOptions,
                fieldOverrides: $subModel->getFieldOverrides()
            );

            $this->_render( 'form', [
                'tableName' => $this->tableName,
                'isEdit'    => true,
                'recordId'  => $id,
                'record'    => $record,
                'row'       => $record->getData(),
                'controls'  => $controls,
                'actionUrl' => '/' . self::PATH . "{$this->tableName}/update/{$id}",
                'backUrl'   => $backUrl,
                'returnUrl' => $backUrl,
                'errors'    => [$e->getMessage()],
            ] );
        }
    }

/**
 * Безопасная проверка адреса возврата (разрешены только внутренние относительные пути)
 */
    private function resolveBackUrl( mixed $rawUrl ): string
    {
        $default = '/' . self::PATH . "{$this->tableName}";
        $url     = trim( (string) $rawUrl );

        if ( $url === '' || !str_starts_with( $url, '/' ) || str_starts_with( $url, '//' ) ) {
            return $default;
        }

        return $url;
    }

##

    /**
     * Удаление записи: POSTself:PATH. @table/delete/@id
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
            $this->addFlash( 'warning', "Запись #{$id} удалена." );
        }

        $this->app->redirect( '/' . self::PATH . "{$this->tableName}" );
    }

}
