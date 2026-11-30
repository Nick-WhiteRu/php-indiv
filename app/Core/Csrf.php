<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Защита от подделки межсайтовых запросов (CSRF):
 * каждая POST-форма содержит секретный токен, привязанный к сессии.
 */
final class Csrf
{
    /**
     * Возвращает CSRF-токен текущей сессии, создавая его при необходимости.
     *
     * @return string 64-символьный шестнадцатеричный токен.
     */
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /**
     * Проверяет токен из запроса. Сравнение за постоянное время (hash_equals)
     * исключает атаку по времени отклика.
     *
     * @param mixed $token Значение поля _csrf из запроса.
     * @return bool
     */
    public static function verify(mixed $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }
}
