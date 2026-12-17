<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine<object> $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Schema\ControlsManager;
use App\Utils\Schema\RelationManager;
use App\Utils\Schema\SchemaManager;
use App\Utils\SmartyCustomExtension;
use flight\Container;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\net\Request;
use flight\net\Route;
use flight\Session;
use Smarty\Smarty;
use Tracy\Debugger;

bdump( [isset( $app ), $app instanceof Engine, $config instanceof Config] );

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if ( !isset( $app ) || !( $app instanceof Engine ) || !( $config instanceof Config ) ) {
    return;
}

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix'      => (string) $config->get( 'session.prefix', 'flight_sess_' ),
    'auto_commit' => true,
];
$savePath = $config->get( 'session.save_path' );
if ( $savePath !== null && $savePath !== '' ) {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if ( PHP_SAPI === 'cli' ) {
    $sessionOptions['start_session'] = false;
}
$session = new Session( $sessionOptions );

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------

if ( $config->isDebug() ) {
    Debugger::enable( Debugger::Development );
} else {
    Debugger::enable( Debugger::Production );
}
Debugger::$logDirectory = LOGS_DIR;
Debugger::$strictMode   = true;

// Хук для автоматического логирования критических ошибок и переноса HTML-дампов
Debugger::$onFatalError[] = static function ( \Throwable $exception ) use ( $logsDir ) {
    Debugger::log( $exception, Debugger::EXCEPTION );

    $htmlDumpDir = $logsDir . DIRECTORY_SEPARATOR . 'tracy_html';
    if ( !is_dir( $htmlDumpDir ) ) {
        mkdir( $htmlDumpDir, 0775, true );
    }

    $files = glob( $logsDir . DIRECTORY_SEPARATOR . 'exception-*.*' );
    if ( is_array( $files ) ) {
        foreach ( $files as $file ) {
            if ( is_file( $file ) ) {
                rename( $file, $htmlDumpDir . DIRECTORY_SEPARATOR . basename( $file ) );
            }
        }
    }
};

//  Подключаем расширения Tracy Bar для браузера
if ( Debugger::$showBar && php_sapi_name() !== 'cli' ) {

    Flight::set( 'flight.content_length', false );

    static $isLoaderInitialized = false;
    if ( $isLoaderInitialized === false ) {
        // Передаем данные в Tracy
        $loader = new TracyExtensionLoader( Flight::app(), [
            'session_data' => $session->getAll(),
        ] );

        $isLoaderInitialized = true;
    }

}
// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if ( DatabaseFactory::isEnabled( $config ) ) {
    $db = DatabaseFactory::create( $config );
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map( 'db', function () use ( $db ) {
        return $db;
    } );
}

// ---------------------------------------------------------------------------
// Smarty
// ---------------------------------------------------------------------------

$smarty = new Smarty();

// Настройка путей Smarty 5
$smarty->setTemplateDir( TEMPLATE_DIR );
$smarty->setCompileDir( COMPILE_DIR );
$smarty->setCacheDir( CACHE_DIR );
$smarty->setConfigDir( CONFIG_DIR_SMARTY );

$smarty->compile_id = 'skeleton_';

$smarty->assign( 'csp_nonce', $nonce );
$smarty->assign( 'app_env', $config->env() );
// Always trailing slash so {{ base_url }}posts joins correctly under subpaths
$smarty->assign( 'base_url', $config->baseUrl() );

// Инициализируем объект расширения
$ext = new SmartyCustomExtension();

// ВРУЧНУЮ вызываем метод регистрации плагинов, передавая туда объект $smarty
$ext->register( $smarty );

// Map Flight render → Twig (single documented view path)
// Map Flight render → Smarty (с автоматической инъекцией flash-уведомлений из сессии)
$app->map( 'renderSmarty', function (
    string $template,
    array  $data = []
) use ( $app, $smarty, $session ) {
    if ( substr( $template, -9 ) !== '.tpl.html' ) {
        $template .= '.tpl.html';
    }

    // Извлекаем flash-сообщения из сессии и очищаем их, если они не были переданы вручную
    if ( !array_key_exists( 'flash_messages', $data ) ) {
        $flashes = (array) $session->get( 'flash_messages', [] );
        if ( !empty( $flashes ) ) {
            $session->delete( 'flash_messages' );
        }
        $data['flash_messages'] = $flashes;
    }

    $smarty->assign( $data );
    $app->response()->write( $smarty->fetch( $template ) );
} );

// ---------------------------------------------------------------------------
// flight\Container + Engine dependencies
// ---------------------------------------------------------------------------
// Создаем экземпляр встроенного контейнера Flight
$container = new Container();

// Регистрируем общие экземпляры (Singletons / Shared), которые мы уже создали
$container->singleton( Engine::class, $app );
$container->singleton( Config::class, $config );
$container->singleton( Smarty::class, $smarty );
$container->singleton( Session::class, $session );

if ( $db instanceof SimplePdo ) {
    $container->singleton( SimplePdo::class, $db );
}

$allowedTables = [
    '__dict_banks',
    '__dict_opf',
    'companies',
    'company_bank_accounts',
    'company_contacts',
    'company_employees',
    'orders',
    'invoices',
    'users',
    'user_tokens',
    'audit_logs',
];
$smarty->assign( 'allowedTables', $allowedTables );

$container->singleton( RelationManager::class, function ( Container $c ) use ( $allowedTables ): RelationManager {
    return new RelationManager(
        db: $c->get( SimplePdo::class ),
        cacheDir: CONFIG_DIR . DIRECTORY_SEPARATOR . 'Schema',
        generateJson: false,
        allowedTables: $allowedTables,
        autoSync: true,
    );
} );

$container->singleton( SchemaManager::class, function ( Container $c ) use ( $allowedTables ): SchemaManager {
    return new SchemaManager(
        db: $c->get( SimplePdo::class ),
        relationManager: $c->get( RelationManager::class ),
        cacheDir: CONFIG_DIR . DIRECTORY_SEPARATOR . 'Schema',
        generateJson: false,
        allowedTables: $allowedTables,
        autoSync: true,
    );
} );

$container->singleton( ControlsManager::class, function ( Container $c ): ControlsManager {
    return new ControlsManager(
        schemaManager: $c->get( SchemaManager::class ),
        relationManager: $c->get( RelationManager::class ),
        smarty: $c->get( Smarty::class ),
    );
} );

$container->set( Route::class, function () use ( $app ) {
    return $app->router()->route( $app->request() );
} );

// Регистрируем обработчик контейнера в Flight
$app->registerContainerHandler( function (
    $class,
    $params
) use ( $container ) {
    // Встроенный контейнер Flight принимает параметры в метод get() вторым аргументом
    return $container->get( $class, $params );
} );

$app->set( 'container', $container );

// Помощник для кода вне роутов: $app->make(SomeClass::class)
$app->map( 'make', function (
    $class,
    $params = []
) use ( $container ) {
    return $container->get( $class, $params );
} );

// В services.php:

$session->set( 'test_sess', $nonce );

// bdump( $container->get( SchemaManager::class ) );
