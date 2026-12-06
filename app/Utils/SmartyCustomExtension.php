<?php

declare ( strict_types = 1 );

namespace App\Utils;

use Smarty\Extension\Base;
use Smarty\Smarty;

final class SmartyCustomExtension extends Base
{
    /**
     * Регистрируем плагины, пробрасывая вызовы в MyUtils через анонимные функции
     */
    public function register( Smarty $smarty ): void
    {
        // --- 1. Нативные функции PHP ---
        $smarty->registerPlugin( 'modifier', 'intval', 'intval' );
        $smarty->registerPlugin( 'modifier', 'dump', 'dump' );
        // $smarty->registerPlugin( 'modifier', 'jlog', 'jlog' );
        $smarty->registerPlugin( 'modifier', 'strpos', 'strpos' );

        // --- 2. Ваша логика модификаторов из MyUtils ---
        $smarty->registerPlugin( 'modifier', 'formatUsd', fn( ...$args ) => MyUtils::formatUsd( ...$args ) );
        $smarty->registerPlugin( 'modifier', 'formatPrice', fn( ...$args ) => MyUtils::formatPrice( ...$args ) );
        $smarty->registerPlugin( 'modifier', 'formatUnp', fn( ...$args ) => MyUtils::modifierFormatUnp( ...$args ) );
        $smarty->registerPlugin( 'modifier', 'formatSize', fn( ...$args ) => MyUtils::formatSize( ...$args ) );
        $smarty->registerPlugin( 'modifier', 'zeroPad', fn( ...$args ) => MyUtils::modifierZeroPad( ...$args ) );
        $smarty->registerPlugin( 'modifier', 'zeroPadRight', fn( ...$args ) => MyUtils::modifierZeroPadRight( ...$args ) );

        // --- 3. Ваша логика функций из MyUtils ---
        $smarty->registerPlugin( 'function', 'asset', fn( ...$args ) => MyUtils::renderAsset( ...$args ) );
        $smarty->registerPlugin( 'function', 'clear_session', fn( ...$args ) => MyUtils::clearSession( ...$args ) );
        $smarty->registerPlugin( 'function', 'csrf_token', fn( ...$args ) => MyUtils::csrfToken( ...$args ) );
        ## $smarty->registerPlugin( 'function', 'csp_nonce', fn( ...$args ) => MyUtils::cspNonce( ...$args ) );
        // Добавляем флаг 'cacheable' => false в третий аргумент
        $smarty->registerPlugin(
            'function',
            'csp_nonce',
            fn( ...$args ) => MyUtils::cspNonce( ...$args ),
            false// Этот параметр указывает Smarty, что плагин НЕЛЬЗЯ кешировать
        );

        $smarty->registerPlugin( 'function', 'admin_urlOLD', fn( ...$args ) => MyUtils::adminUrlOld( ...$args ) );
        $smarty->registerPlugin( 'function', 'makeAdminerUrl', fn( ...$args ) => MyUtils::makeAdminerUrl( ...$args ) );
    }
}
