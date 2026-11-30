<?php
/**
 * Начальная загрузка приложения: автозагрузка классов, конфигурация,
 * обработка ошибок, заголовки безопасности и запуск сессии.
 */

declare(strict_types=1);

use App\Core\Config;
use App\Core\Session;

define('BASE_PATH', dirname(__DIR__));

/*
 * PSR-4-подобная автозагрузка: App\Core\Router -> app/Core/Router.php.
 * Composer не требуется, проект запускается «из коробки».
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

Config::load(BASE_PATH . '/config/config.php');
date_default_timezone_set((string) config('app.timezone', 'UTC'));
mb_internal_encoding('UTF-8');

$debug = (bool) config('app.debug');
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

// Предупреждения PHP превращаются в исключения — ошибки не «проглатываются» молча.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

if (PHP_SAPI !== 'cli') {
    // Заголовки безопасности: запрет встраивания во фрейм (clickjacking),
    // запрет «угадывания» MIME-типа и строгая политика источников контента (CSP против XSS).
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; "
        . "script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
    Session::start();
}
