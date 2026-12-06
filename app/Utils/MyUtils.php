<?php

declare ( strict_types = 1 );

namespace App\Utils;

use Flight;

final class MyUtils
{

    // ==========================================
    // ЛОГИКА МОДИФИКАТОРОВ
    // ==========================================

    public static function renderAsset( array $params ): string
    {
        return '/' . ltrim( $params['path'] ?? '', '/' );
    }

    public static function formatUsd(
        $price = 1,
        $rval = 4,
        $decimalSeparator = '.',
        $thousandsSeparator = '',
        $unitSymbol = ''
    ): string {
        return $unitSymbol . formatPrice( $price, $rval );
    }

    public static function formatSize( $file_size )
    {
        if ( $file_size >= 1073741824 ) {
            $file_size = round( $file_size / 1073741824 * 100 ) / 100 . ' Gb';
        } elseif ( $file_size >= 1048576 ) {
            $file_size = round( $file_size / 1048576 * 100 ) / 100 . ' Mb';
        } elseif ( $file_size >= 1024 ) {
            $file_size = round( $file_size / 1024 * 100 ) / 100 . ' Kb';
        } else {
            $file_size = $file_size . ' b';
        }

        return $file_size;
    }
    public static function formatPrice(
        $price,
        $rval = 2,
        $decimalSeparator = '.',
        $thousandsSeparator = ''
    ) {
        // Проверка входных данных
        if ( !is_numeric( $price ) ) {
            return 1.0000;
        }

        return number_format( round( $price, $rval ), $rval, $decimalSeparator, $thousandsSeparator );
    }

    public static function modifierFormatUnp( $string ): string
    {
        $digits = preg_replace( '/\D/', '', (string) $string );

        return preg_replace( '/(\d{3})(\d{3})(\d{3})/', '$1 $2 $3', $digits ) ?? '';
    }

    public static function modifierZeroPad(
        $number,
        $length = 2,
        $symbol = '0'

    ): string {
        return str_pad( (string) $number, (int) $length, (string) $symbol, STR_PAD_LEFT );
    }
    public static function modifierZeroPadRight(
        $number,
        $length = 2,
        $symbol = '0'
    ): string {
        return str_pad( (string) $number, (int) $length, (string) $symbol, STR_PAD_RIGHT );
    }

    // ==========================================
    // ЛОГИКА ФУНКЦИЙ (ТЕГОВ)
    // ==========================================

    public static function clearSession( array $params ): string
    {
        $key = $params['key'] ?? 'flash_messages';
        Flight::session()->delete( $key );

        return '';
    }

    // Добавлен array $params
    public static function csrfToken( array $params ): string
    {
        $csrfToken = Flight::session()->get( 'csrf_token' );

        return '<input class="smarty-csrf" type="hidden" name="csrf_token" value="' . $csrfToken . '">';
    }

    // Добавлен array $params
    public static function cspNonce( array $params ): string
    {
        $nonce = Flight::get( 'csp_nonce' );

        return 'nonce="' . $nonce . '"';
    }

/*    public static function adminUrlOld(
        array $params,
              $smarty
    ): string {
        $queryData = Flight::request()->query->getData();
        $newData   = array_merge( $currentData, $params );
        $newData   = array_filter( $newData, fn( $v ) => $v !== '' && $v !== null );

        $subPage = $smarty->getTemplateVars( 'sub_page' );
        $page    = $newData['page'] ?? $smarty->getTemplateVars( 'current_page' ) ?? 1;
        $limit   = $newData['limit'] ?? $smarty->getTemplateVars( 'limit' ) ?? 20;
        $sort    = $newData['sort'] ?? $smarty->getTemplateVars( 'sort_field' ) ?? 'id';
        $dir     = $newData['dir'] ?? $smarty->getTemplateVars( 'sort_direction' ) ?? 'asc';

        unset( $newData['page'], $newData['limit'], $newData['sort'], $newData['dir'] );

        $path        = "/{$subPage}/page/{$page}/limit/{$limit}/sort/{$sort}/{$dir}";
        $queryString = !empty( $newData ) ? '?' . http_build_query( $newData ) : '';

        return $path . $queryString;
    }
*/
    public static function makeAdminerUrl(
        array $params,
              $template
    ): string {
        // 1. Собираем GET-параметры
        $queryData = Flight::request()->query->getData();
        $newData   = array_merge( $queryData, $params );
        $newData   = array_filter( $newData, fn( $v ) => $v !== '' && $v !== null );

        // 2. Берем переменные напрямую из контекста выполняющегося шаблона ($template)
        $smarty_db = $template->getTemplateVars( 'smarty_db' );
        $dataDPT   = $template->getTemplateVars( 'dataDPT' );

        // Безопасно достаем tableName из массива dataDPT
        $tableName = $dataDPT['tableName'] ?? null;

        // 3. Логика приоритетов: параметры из шаблона -> данные из контроллера -> дефолт
        $tableName = $newData['tableName'] ?? $tableName ?? 'companies';

        // 4. Формируем URL
        $path = 'https://' . $_SERVER['SERVER_NAME'] . '/dev/adminer.php?' . $smarty_db . "&select={$tableName}";

        return $path;
    }

}
