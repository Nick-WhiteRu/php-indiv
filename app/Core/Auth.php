<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Аутентификация: вход, выход, получение текущего пользователя и проверка ролей.
 */
final class Auth
{
    /** @var array<string, mixed>|null|false Кэш пользователя на время запроса (false — ещё не загружен). */
    private static array|null|false $user = false;

    /**
     * Текущий пользователь или null для гостя.
     * Заблокированный пользователь и сессия с чужого браузера принудительно разлогиниваются.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$user !== false) {
            return self::$user;
        }
        self::$user = null;

        $id = Session::get('user_id');
        if (!$id) {
            return null;
        }
        if (Session::get('_fingerprint') !== self::fingerprint()) {
            self::logout();
            return null;
        }
        $user = User::find((int) $id);
        if ($user === null || (int) $user['is_blocked'] === 1) {
            self::logout();
            return null;
        }
        return self::$user = $user;
    }

    /**
     * @return bool Авторизован ли пользователь.
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * @return int|null Идентификатор текущего пользователя.
     */
    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    /**
     * Проверяет, что у пользователя одна из указанных ролей.
     *
     * @param string ...$roles Допустимые роли.
     * @return bool
     */
    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    /**
     * @return bool Является ли пользователь администратором.
     */
    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    /**
     * Авторизует пользователя: новый ID сессии защищает от фиксации сессии.
     *
     * @param array<string, mixed> $user Запись пользователя из БД.
     * @return void
     */
    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('_fingerprint', self::fingerprint());
        User::touchLogin((int) $user['id']);
        self::$user = false;
    }

    /**
     * Завершает сеанс пользователя.
     *
     * @return void
     */
    public static function logout(): void
    {
        Session::remove('user_id');
        Session::remove('_fingerprint');
        Session::regenerate();
        self::$user = null;
    }

    /**
     * «Отпечаток» клиента: украденная cookie сессии не сработает в другом браузере.
     *
     * @return string
     */
    private static function fingerprint(): string
    {
        return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'cli');
    }
}
