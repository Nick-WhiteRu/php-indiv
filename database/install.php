<?php
/**
 * Консольный установщик базы данных.
 *
 * Использование:
 *   php database/install.php            — создать таблицы и заполнить демо-данными
 *   php database/install.php --no-demo  — только таблицы, категории и администратор
 *
 * ВНИМАНИЕ: существующие таблицы будут удалены и созданы заново.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Установщик запускается только из командной строки.');
}

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/Installer.php';

$withDemo = !in_array('--no-demo', $argv, true);
$driver = config('db.driver') === 'mysql' ? 'MySQL' : 'SQLite';

echo "SafeTask: установка базы данных ($driver)...\n";
try {
    (new Installer())->run($withDemo);
} catch (Throwable $e) {
    fwrite(STDERR, 'Ошибка: ' . $e->getMessage() . "\n");
    if ($driver === 'MySQL') {
        fwrite(STDERR, "Проверьте, что MySQL запущен и параметры DB_* в config/config.php верны.\n");
    }
    exit(1);
}

echo "Готово!\n\n";
echo "Учётные записи:\n";
echo "  Администратор: admin@safetask.local / Admin123!\n";
if ($withDemo) {
    echo "  Заказчик:      customer@safetask.local / Customer123!\n";
    echo "  Исполнитель:   freelancer@safetask.local / Freelancer123!\n";
}
