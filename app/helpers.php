<?php
/**
 * Глобальные функции-помощники, используемые в контроллерах и шаблонах.
 */

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;

/**
 * Экранирует строку для безопасного вывода в HTML (защита от XSS).
 *
 * @param mixed $value Любое скалярное значение или null.
 * @return string Строка, в которой спецсимволы HTML заменены сущностями.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Возвращает значение параметра конфигурации по «точечному» ключу.
 *
 * @param string $key     Ключ вида "db.driver".
 * @param mixed  $default Значение по умолчанию, если ключ не найден.
 * @return mixed
 */
function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/**
 * Базовый путь приложения относительно корня веб-сервера
 * (пустая строка при запуске через `php -S`, "/safetask/public" в XAMPP).
 *
 * @return string
 */
function base_path_url(): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/.');
        // Проект открыт как /safetask/ (корневой .htaccess перенаправляет в public/):
        // в адресах страниц «/public» не нужен.
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_ends_with($base, '/public') && !str_starts_with($uri, $base . '/') && $uri !== $base) {
            $base = substr($base, 0, -strlen('/public'));
        }
    }
    return $base;
}

/**
 * Формирует URL внутри приложения с учётом базового пути и GET-параметров.
 *
 * @param string               $path  Путь, начинающийся с "/".
 * @param array<string, mixed> $query Параметры строки запроса.
 * @return string
 */
function url(string $path = '/', array $query = []): string
{
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return base_path_url() . $path . ($query ? '?' . http_build_query($query) : '');
}

/**
 * URL статического файла из каталога public/assets с меткой версии для сброса кэша.
 *
 * @param string $file Путь относительно public/assets.
 * @return string
 */
function asset(string $file): string
{
    $full = BASE_PATH . '/public/assets/' . $file;
    $version = is_file($full) ? filemtime($full) : 0;
    return base_path_url() . '/assets/' . $file . '?v=' . $version;
}

/**
 * Форматирует денежную сумму, хранящуюся в копейках, в рубли.
 *
 * @param int $cents Сумма в копейках.
 * @return string Например, "1 500,00 ₽".
 */
function money(int $cents): string
{
    return number_format($cents / 100, 2, ',', ' ') . ' ₽';
}

/**
 * Преобразует пользовательский ввод суммы в рублях в копейки.
 *
 * @param mixed $rubles Строка вида "1500", "1500.50" или "1500,50".
 * @return int
 */
function to_cents(mixed $rubles): int
{
    return (int) round((float) str_replace([',', ' '], ['.', ''], (string) $rubles) * 100);
}

/**
 * Форматирует дату из БД в человекочитаемый вид.
 *
 * @param string|null $date     Дата в формате, понятном strtotime().
 * @param bool        $withTime Выводить ли время.
 * @return string
 */
function format_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '—';
    }
    return date($withTime ? 'd.m.Y H:i' : 'd.m.Y', strtotime($date));
}

/**
 * Текущая дата и время в формате, единообразном для MySQL и SQLite.
 *
 * @return string
 */
function now(): string
{
    return date('Y-m-d H:i:s');
}

/**
 * Скрытое поле формы с CSRF-токеном.
 *
 * @return string HTML-код поля.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/**
 * Значение поля из предыдущей (неуспешной) отправки формы.
 *
 * @param string $field   Имя поля.
 * @param mixed  $default Значение по умолчанию.
 * @return string
 */
function old(string $field, mixed $default = ''): string
{
    $old = Session::get('_old_input', []);
    return (string) ($old[$field] ?? $default);
}

/**
 * Текст ошибки валидации для конкретного поля.
 *
 * @param string $field Имя поля.
 * @return string|null
 */
function field_error(string $field): ?string
{
    $errors = Session::get('_errors', []);
    return $errors[$field] ?? null;
}

/**
 * HTML-блок с ошибкой поля (или пустая строка) — для вывода под полем формы.
 *
 * @param string $field Имя поля.
 * @return string
 */
function error_html(string $field): string
{
    $msg = field_error($field);
    return '<div class="field-error" data-error-for="' . e($field) . '">' . ($msg ? e($msg) : '') . '</div>';
}

/**
 * Текущий авторизованный пользователь.
 *
 * @return array<string, mixed>|null
 */
function auth_user(): ?array
{
    return Auth::user();
}

/**
 * Человекочитаемая подпись для кода статуса или роли.
 *
 * @param string $group Группа: task, proposal, deal, role, type, tx.
 * @param string $code  Код значения.
 * @return string
 */
function label(string $group, string $code): string
{
    static $labels = [
        'task' => ['open' => 'Открыта', 'in_progress' => 'В работе', 'completed' => 'Завершена', 'cancelled' => 'Отменена'],
        'proposal' => ['pending' => 'На рассмотрении', 'accepted' => 'Принят', 'rejected' => 'Отклонён', 'withdrawn' => 'Отозван'],
        'deal' => [
            'in_progress' => 'В работе', 'submitted' => 'На проверке', 'disputed' => 'Арбитраж',
            'completed' => 'Завершена', 'refunded' => 'Возврат заказчику',
        ],
        'role' => ['customer' => 'Заказчик', 'freelancer' => 'Исполнитель', 'admin' => 'Администратор'],
        'type' => ['micro' => 'Микрозадача', 'project' => 'Проект'],
        'tx' => [
            'deposit' => 'Пополнение', 'withdrawal' => 'Вывод средств', 'escrow_hold' => 'Резерв по сделке',
            'escrow_release' => 'Оплата по сделке', 'refund' => 'Возврат по сделке',
        ],
    ];
    return $labels[$group][$code] ?? $code;
}

/**
 * Склонение существительного после числа (1 задача, 2 задачи, 5 задач).
 *
 * @param int    $n     Число.
 * @param string $one   Форма для 1.
 * @param string $few   Форма для 2–4.
 * @param string $many  Форма для 5–20.
 * @return string
 */
function plural(int $n, string $one, string $few, string $many): string
{
    $mod10 = $n % 10;
    $mod100 = $n % 100;
    $form = match (true) {
        $mod10 === 1 && $mod100 !== 11 => $one,
        $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20) => $few,
        default => $many,
    };
    return $n . ' ' . $form;
}

/**
 * Перенаправляет на указанный путь приложения и завершает выполнение скрипта.
 *
 * @param string               $path  Путь внутри приложения.
 * @param array<string, mixed> $query GET-параметры.
 * @return never
 */
function redirect(string $path, array $query = []): never
{
    header('Location: ' . url($path, $query), true, 302);
    exit;
}
