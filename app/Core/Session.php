<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Управление сессией: безопасные параметры cookie, тайм-аут бездействия,
 * flash-сообщения и сохранение ввода формы между запросами.
 */
final class Session
{
    /**
     * Запускает сессию с защищёнными параметрами cookie.
     *
     * @return void
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionDir = BASE_PATH . '/storage/sessions';
        if (is_dir($sessionDir) && is_writable($sessionDir)) {
            session_save_path($sessionDir);
        }

        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        ini_set('session.use_strict_mode', '1');   // отклонять неизвестные ID (защита от фиксации сессии)
        ini_set('session.use_only_cookies', '1');  // ID сессии никогда не передаётся в URL
        session_name('SAFETASK_SID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,   // cookie недоступна из JavaScript
            'samesite' => 'Lax',  // базовая защита от CSRF
        ]);
        session_start();

        $now = time();
        $last = $_SESSION['_last_activity'] ?? $now;
        if (isset($_SESSION['user_id']) && $now - $last > (int) config('security.session_lifetime', 1800)) {
            unset($_SESSION['user_id'], $_SESSION['_fingerprint']);
            session_regenerate_id(true);
            self::flash('warning', 'Сессия завершена из-за длительного бездействия. Войдите снова.');
        }
        $_SESSION['_last_activity'] = $now;

        // Ошибки и старый ввод живут ровно один запрос после редиректа.
        $_SESSION['_errors'] = $_SESSION['_next_errors'] ?? [];
        $_SESSION['_old_input'] = $_SESSION['_next_old'] ?? [];
        unset($_SESSION['_next_errors'], $_SESSION['_next_old']);
    }

    /**
     * @param string $key     Ключ.
     * @param mixed  $default Значение по умолчанию.
     * @return mixed Значение из сессии.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * @param string $key   Ключ.
     * @param mixed  $value Значение.
     * @return void
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * @param string $key Ключ удаляемого значения.
     * @return void
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Генерирует новый идентификатор сессии (вызывается при входе/выходе).
     *
     * @return void
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Добавляет сообщение, которое будет показано на следующей странице.
     *
     * @param string $type    success | error | warning | info.
     * @param string $message Текст сообщения.
     * @return void
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * Извлекает и очищает накопленные flash-сообщения.
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function pullFlash(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $messages;
    }

    /**
     * Сохраняет ошибки валидации и введённые данные для следующего запроса.
     *
     * @param array<string, string> $errors Ошибки по полям.
     * @param array<string, mixed>  $input  Введённые данные (пароли отбрасываются).
     * @return void
     */
    public static function withErrors(array $errors, array $input): void
    {
        foreach (['password', 'password_confirmation', 'current_password', 'captcha', '_csrf'] as $secret) {
            unset($input[$secret]);
        }
        $_SESSION['_next_errors'] = $errors;
        $_SESSION['_next_old'] = $input;
    }
}
