<?php
/**
 * Единая точка входа (Front Controller): все запросы проходят через этот файл.
 */

declare(strict_types=1);

// Встроенный сервер PHP (php -S) сам отдаёт существующие статические файлы.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && $file !== __FILE__) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Core\Router;
use App\Core\View;

// Первый запуск на SQLite: база создаётся и наполняется демо-данными автоматически.
if (config('db.driver') !== 'mysql' && !is_file((string) config('db.sqlite_path'))) {
    require BASE_PATH . '/database/Installer.php';
    (new Installer())->run(true);
}

$router = new Router();
require BASE_PATH . '/app/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (HttpException $e) {
    http_response_code($e->status);
    echo View::render('errors/error', ['title' => 'Ошибка ' . $e->status, 'status' => $e->status, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    $message = config('app.debug')
        ? get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'Внутренняя ошибка сервера. Попробуйте позже.';
    echo View::render('errors/error', ['title' => 'Ошибка 500', 'status' => 500, 'message' => $message]);
}
