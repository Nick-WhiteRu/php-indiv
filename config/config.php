<?php
/**
 * Главный файл конфигурации приложения SafeTask.
 *
 * Любое значение можно переопределить переменной окружения
 * (например, DB_DRIVER=mysql), не изменяя этот файл.
 */

declare(strict_types=1);

$env = static fn (string $key, mixed $default): mixed => ($v = getenv($key)) === false ? $default : $v;

return [
    'app' => [
        'name'        => 'SafeTask',
        'url'         => $env('APP_URL', 'http://localhost:8000'),
        // В режиме debug показываются ошибки и доступен «почтовый ящик разработчика» /dev/mail.
        // На боевом сервере обязательно выставьте false.
        'debug'       => filter_var($env('APP_DEBUG', true), FILTER_VALIDATE_BOOL),
        'timezone'    => $env('APP_TIMEZONE', 'Europe/Moscow'),
        // Комиссия площадки (в процентах), удерживается при выплате исполнителю.
        'fee_percent' => (int) $env('APP_FEE_PERCENT', 5),
        'per_page'    => 10,
    ],

    'db' => [
        // sqlite — запуск без установки СУБД; mysql — MySQL/MariaDB (XAMPP, OpenServer и т.п.)
        'driver'      => $env('DB_DRIVER', 'sqlite'),
        'sqlite_path' => $env('DB_SQLITE_PATH', dirname(__DIR__) . '/storage/database.sqlite'),
        'host'        => $env('DB_HOST', '127.0.0.1'),
        'port'        => (int) $env('DB_PORT', 3306),
        'database'    => $env('DB_DATABASE', 'safetask'),
        'username'    => $env('DB_USERNAME', 'root'),
        'password'    => $env('DB_PASSWORD', ''),
        'charset'     => 'utf8mb4',
    ],

    'mail' => [
        // log  — письма сохраняются в storage/mail/*.eml (удобно для разработки и защиты работы);
        // mail — стандартная функция mail() PHP;
        // smtp — встроенный SMTP-клиент (Gmail, Яндекс, Mail.ru и т.п.).
        'driver'    => $env('MAIL_DRIVER', 'log'),
        'from'      => $env('MAIL_FROM', 'noreply@safetask.local'),
        'from_name' => 'SafeTask',
        'smtp'      => [
            'host'       => $env('SMTP_HOST', 'smtp.yandex.ru'),
            'port'       => (int) $env('SMTP_PORT', 465),
            'encryption' => $env('SMTP_ENCRYPTION', 'ssl'), // ssl | tls | none
            'username'   => $env('SMTP_USERNAME', ''),
            'password'   => $env('SMTP_PASSWORD', ''),
            'timeout'    => 15,
        ],
    ],

    'security' => [
        'session_lifetime'       => 1800, // секунд бездействия до автоматического выхода
        'max_login_attempts'     => 5,    // неудачных попыток до временной блокировки
        'lockout_minutes'        => 15,
        'captcha_after_failures' => 2,    // после скольких ошибок входа показывать CAPTCHA
        'reset_token_ttl'        => 3600, // время жизни ссылки восстановления пароля, сек
    ],
];
