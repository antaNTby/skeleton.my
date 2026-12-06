<?php
declare ( strict_types = 1 );

namespace App\Utils;

use Flight; // Добавьте этот импорт в начало файла
use Smarty\Smarty;

/**
 * Автономный класс вычисления математики пагинации.
 * На основе архитектурной логики Nette Paginator.
 */
class MyPaginator
{
    private int $base                = 1;
    private int $itemsPerPage        = 1;
    private int $page                = 1;
    private ?int $itemCount          = null;
    private ?int $defaultItemPerPage = 32;

    // 1. Объявляем свойство без дефолтного значения или со значением null/[]
    private ?array $availableLimits = [];

    // 2. Инициализируем массив динамически в конструкторе
    public function __construct()
    {
/*        $this->availableLimits = [
            intdiv( $this->defaultItemPerPage, 8 ),
            intdiv( $this->defaultItemPerPage, 4 ),
            intdiv( $this->defaultItemPerPage, 2 ),
            $this->defaultItemPerPage,
            $this->defaultItemPerPage * 2,
            $this->defaultItemPerPage * 4,
            $this->defaultItemPerPage * 8,
            $this->defaultItemPerPage * 16,
        ];*/
        $this->availableLimits = [
            4, 16, 32, 64, 128, 256,
        ];

    }

    /**
     * Установить номер текущей страницы
     */
    public function setPage( int $page ): static
    {
        $this->page = $page;

        return $this;
    }

    /**
     * Получить скорректированный валидный номер текущей страницы
     */
    public function getPage(): int
    {
        return $this->base + $this->getPageIndex();
    }

    /**
     * Получить номер первой страницы (база)
     */
    public function getFirstPage(): int
    {
        return $this->base;
    }

    /**
     * Получить номер последней доступной страницы
     */
    public function getLastPage(): ?int
    {
        return $this->itemCount === null
        ? null
        : $this->base + max( 0, $this->getPageCount() - 1 );
    }

    /**
     * Возвращает порядковый номер первого элемента на текущей странице (для вывода "Показано с X по Y")
     */
    public function getFirstItemOnPage(): int
    {
        return $this->itemCount !== 0
        ? $this->getOffset() + 1
        : 0;
    }

    /**
     * Возвращает порядковый номер последнего элемента на текущей странице
     */
    public function getLastItemOnPage(): int
    {
        return $this->getOffset() + $this->getLength();
    }

    /**
     * Изменить точку отсчета страниц (по умолчанию 1)
     */
    public function setBase( int $base ): static
    {
        $this->base = $base;

        return $this;
    }

    /**
     * Получить точку отсчета страниц
     */
    public function getBase(): int
    {
        return $this->base;
    }

    /**
     * Возвращает индекс страницы, всегда начинающийся с 0 (внутренний расчет)
     */
    protected function getPageIndex(): int
    {
        $index = max( 0, $this->page - $this->base );

        return $this->itemCount === null
        ? $index
        : min( $index, max( 0, $this->getPageCount() - 1 ) );
    }

    /**
     * Проверка: является ли текущая страница первой
     */
    public function isFirst(): bool
    {
        return $this->getPageIndex() === 0;
    }

    /**
     * Проверка: является ли текущая страница последней
     */
    public function isLast(): bool
    {
        return $this->itemCount === null
        ? false
        : $this->getPageIndex() >= $this->getPageCount() - 1;
    }

    /**
     * Получить общее количество страниц
     */
    public function getPageCount(): ?int
    {
        return $this->itemCount === null
        ? null
        : max( 0, (int) ceil( $this->itemCount / $this->itemsPerPage ) );
    }

    /**
     * Установить количество элементов на одну страницу
     */
    public function setItemsPerPage( int $itemsPerPage ): static
    {
        $this->itemsPerPage = max( 1, $itemsPerPage );

        return $this;
    }

    /**
     * Получить количество элементов на одной странице
     */
    public function getItemsPerPage(): int
    {
        return $this->itemsPerPage;
    }

    /**
     * Установить общее количество записей в таблице БД
     */
    public function setItemCount( ?int $itemCount = null ): static
    {
        $this->itemCount = $itemCount === null ? null : max( 0, $itemCount );

        return $this;
    }

    /**
     * Получить общее количество записей
     */
    public function getItemCount(): ?int
    {
        return $this->itemCount;
    }

    /**
     * Возвращает чистый OFFSET для подстановки в LIMIT ?, ? вашего SQL-запроса
     */
    public function getOffset(): int
    {
        return $this->getPageIndex() * $this->itemsPerPage;
    }

    /**
     * Абсолютное смещение при обратном отсчете страниц (для логов/комментариев)
     */
    public function getCountdownOffset(): ?int
    {
        return $this->itemCount === null
        ? null
        : max( 0, $this->itemCount - ( $this->getPageIndex() + 1 ) * $this->itemsPerPage );
    }

    /**
     * Возвращает реальную длину выборки (чистый LIMIT) для SQL-запроса
     */
    public function getLength(): int
    {
        return $this->itemCount === null
        ? $this->itemsPerPage
        : max( 0, min( $this->itemsPerPage, $this->itemCount - $this->getPageIndex() * $this->itemsPerPage ) );
    }

    /**
     * Вычислить и установить текущую страницу на основе переданного OFFSET базы данных
     */
    public function setOffsetPageByCalculatedOffset( int $offset ): static
    {
        $pageIndex = (int) floor( $offset / $this->itemsPerPage );
        // Переводим индекс обратно в номер страницы с учетом базовой точки отсчета
        $this->page = $this->getBase() + $pageIndex;

        return $this;
    }

    public function getSlidingPages( int $radius = 3 ): array
    {
        $totalPages = $this->getPageCount() ?? 1;

        // Если страниц мало, просто возвращаем весь список
        // if ( $totalPages <= ( $radius * 2 ) + 3 ) {
        //     return range( 1, $totalPages );
        // }
        if ( $totalPages <= 8 ) {
            return range( 1, $totalPages );
        }

        $currentPage = $this->getPage();

        // 1. Начальный сегмент (первые страницы)
        $firstPages = range( 1, min( $radius, $totalPages ) );

        // 2. Конечный сегмент (последние страницы)
        $lastPages = range( max( 1, $totalPages - $radius + 1 ), $totalPages );

        // 3. Средний сегмент (математический центр пагинации)
        $middle      = (int) floor( $totalPages / 2 );
        $middleStart = max( 1, $middle - (int) floor( $radius / 2 ) );
        $middleEnd   = min( $totalPages, $middleStart + $radius - 1 );
        $middlePages = range( $middleStart, $middleEnd );

        // 4. Окрестность текущей страницы (соседние страницы)
        $neighbourStart = max( 1, $currentPage - $radius );
        $neighbourEnd   = min( $totalPages, $currentPage + $radius );
        $neighbourPages = range( $neighbourStart, $neighbourEnd );

        // 5. Дополнительные промежуточные сегменты в зависимости от положения текущей страницы
        $sameSegmentPages     = [];
        $oppositeSegmentPages = [];

        if ( $currentPage < min( $middlePages ) ) {
            $oppositeSegmentPages = $this->calculateAdditionalPages( max( $middlePages ), min( $lastPages ), $radius, $totalPages );
            $sameSegmentPages     = $this->calculateAdditionalPages( max( $firstPages ), min( $middlePages ), $radius, $totalPages );
        } elseif ( $currentPage > max( $middlePages ) ) {
            $oppositeSegmentPages = $this->calculateAdditionalPages( max( $firstPages ), min( $middlePages ), $radius, $totalPages );
            $sameSegmentPages     = $this->calculateAdditionalPages( max( $middlePages ), min( $lastPages ), $radius, $totalPages );
        }

        // Объединяем все сегменты в один массив
        $merged = array_merge(
            [$currentPage],
            $firstPages,
            $sameSegmentPages,
            $neighbourPages,
            $oppositeSegmentPages,
            $middlePages,
            $lastPages
        );

        // Убираем дубликаты и фильтруем корректность границ
        $merged = array_unique( $merged );
        $pages  = array_filter( $merged, fn( $p ) => $p > 0 && $p <= $totalPages );
        sort( $pages );

        // Формируем финальную ленту, подставляя строку ' ...' в местах разрывов
        $result = [];
        for ( $i = 0; $i < count( $pages ); $i++ ) {
            $result[] = $pages[$i];

            if ( isset( $pages[$i + 1] ) && ( $pages[$i + 1] - $pages[$i] ) > 1 ) {
                $result[] = ' ...';
            }
        }

        return $result;
    }

    /**
     * Вспомогательный метод расчета промежуточных страниц сегмента
     */
    private function calculateAdditionalPages(
        int $start,
        int $end,
        int $radius,
        int $totalPages
    ): array {
        if ( $end <= $start ) {
            return [];
        }

        $midStart = (int) floor( $start + ( $end - $start ) / 2 - ( $radius / 2 ) );
        $midEnd   = (int) floor( $start + ( $end - $start ) / 2 + ( $radius / 2 ) );

        $midStart = max( 1, min( $midStart, $totalPages ) );
        $midEnd   = max( 1, min( $midEnd, $totalPages ) );

        if ( $midStart > $midEnd ) {
            return [];
        }

        return range( $midStart, $midEnd );
    }

    public function render(
        string   $baseUrl,
        string   $sort,
        string   $direction,
        array    $availableLimits,
        callable $urlBuilder,
        ?string  $templatePath = null
    ): array {
        $totalCount   = $this->getItemCount() ?? 0;
        $itemsPerPage = $this->getItemsPerPage();
        $isAll        = ( $totalCount > 0 && $itemsPerPage >= $totalCount && ( $availableLimits === [] || !in_array( $itemsPerPage, $availableLimits, true ) ) );

        // 1. Генерируем опции для выпадающего списка лимитов
        $availableLimits = ( $availableLimits === [] ) ? $this->availableLimits : $availableLimits;
        $limitOptions    = [];

        foreach ( $availableLimits as $lim ) {
            $limitOptions[] = [
                'value'     => $lim,
                'is_active' => !$isAll && $itemsPerPage === $lim,
                'url'       => $urlBuilder( [
                    'page'      => 1,
                    'limit'     => $lim,
                    'sort'      => $sort,
                    'direction' => $direction,
                ] ),
            ];
        }

        // 2. Ссылка на "Показать всё"
        $allUrl = $urlBuilder( [
            'page'      => 1,
            'limit'     => 'all',
            'sort'      => $sort,
            'direction' => $direction,
        ] );

        // 3. Формируем массив данных
        if ( $isAll ) {
            $paginatorArray = [
                'is_all'        => true,
                'current'       => 1,
                'total_pages'   => 1,
                'total_items'   => $totalCount,
                'from_item'     => $totalCount > 0 ? 1 : 0,
                'to_item'       => $totalCount,
                'has_prev'      => false,
                'has_next'      => false,
                'is_first'      => true,
                'is_last'       => true,
                'pages'         => [],
                'prev_url'      => $allUrl,
                'next_url'      => $allUrl,
                'start_url'     => $allUrl,
                'end_url'       => $allUrl,
                'sub_base_url'  => $baseUrl,
                'current_limit' => 'all',
                'current_sort'  => $sort,
                'current_dir'   => $direction,
                'limit_options' => $limitOptions,
                'all_url'       => $allUrl,
            ];
        } else {
            $totalPages = $this->getPageCount() ?: 1;
            $rawPages   = $this->getSlidingPages( 2 );
            $pages      = [];

            foreach ( $rawPages as $p ) {
                if ( $p === ' ...' ) {
                    $pages[] = [
                        'number'   => ' ...',
                        'active'   => false,
                        'disabled' => true,
                        'href'     => ' #',
                    ];

                } else {
                    $pages[] = [
                        'number'   => (int) $p,
                        'active'   => (int) $p === $this->getPage(),
                        'disabled' => false,
                        'href'     => $urlBuilder( [
                            'page'      => (int) $p,
                            'limit'     => $itemsPerPage,
                            'sort'      => $sort,
                            'direction' => $direction,
                        ] ),
                    ];
                }
            }

            $paginatorArray = [
                'is_all'        => false,
                'current'       => $this->getPage(),
                'total_pages'   => $totalPages,
                'total_items'   => $totalCount,
                'from_item'     => $this->getFirstItemOnPage(),
                'to_item'       => $this->getLastItemOnPage(),
                'has_prev'      => !$this->isFirst(),
                'has_next'      => !$this->isLast(),
                'is_first'      => $this->isFirst(),
                'is_last'       => $this->isLast(),
                'pages'         => $pages,
                'prev_url'      => $urlBuilder( ['page' => max( 1, $this->getPage() - 1 ), 'limit' => $itemsPerPage, 'sort' => $sort, 'direction' => $direction] ),
                'next_url'      => $urlBuilder( ['page' => min( $totalPages, $this->getPage() + 1 ), 'limit' => $itemsPerPage, 'sort' => $sort, 'direction' => $direction] ),
                'start_url'     => $urlBuilder( ['page' => 1, 'limit' => $itemsPerPage, 'sort' => $sort, 'direction' => $direction] ),
                'end_url'       => $urlBuilder( ['page' => $totalPages, 'limit' => $itemsPerPage, 'sort' => $sort, 'direction' => $direction] ),
                'sub_base_url'  => $baseUrl,
                'current_limit' => $itemsPerPage,
                'current_sort'  => $sort,
                'current_dir'   => $direction,
                'limit_options' => $limitOptions,
                'all_url'       => $allUrl,
            ];
        }

// В конце App\Utils\MyPaginator::render():
/** @var \Smarty\Smarty $smarty */
        $smarty = Flight::make( Smarty::class );

        $renderTpl = function ( string $tpl ) use ( $smarty, $paginatorArray ): string {
            $data = $smarty->createData( $smarty );
            $data->assign( 'paginator', $paginatorArray );

            return $smarty->fetch( $tpl, $data );
        };

        return [
            'html'        => $renderTpl( 'atoms/paginator.tpl.html' ),
            'html_top'    => $renderTpl( 'atoms/paginator_top.tpl.html' ),
            'html_bottom' => $renderTpl( 'atoms/paginator_bottom.tpl.html' ),
            'array'       => $paginatorArray,
        ];

    }

}
