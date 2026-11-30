<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Токены восстановления пароля. В БД хранится только SHA-256 от токена,
 * поэтому утечка таблицы не позволяет воспользоваться ссылками из писем.
 */
final class PasswordReset
{
    /**
     * Создаёт новый одноразовый токен (старые токены пользователя аннулируются).
     *
     * @param int $userId Пользователь.
     * @return string Токен в открытом виде — передаётся только в письме.
     */
    public static function create(int $userId): string
    {
        Database::execute('DELETE FROM password_resets WHERE user_id = ?', [$userId]);
        $token = bin2hex(random_bytes(32));
        Database::insert('password_resets', [
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + (int) config('security.reset_token_ttl', 3600)),
            'used_at'    => null,
            'created_at' => now(),
        ]);
        return $token;
    }

    /**
     * Находит действующий (не использованный и не просроченный) токен.
     *
     * @param string $token Токен из ссылки.
     * @return array<string, mixed>|null
     */
    public static function findValid(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::fetch(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), now()]
        );
    }

    /**
     * @param int $id Идентификатор записи токена.
     * @return void
     */
    public static function markUsed(int $id): void
    {
        Database::update('password_resets', $id, ['used_at' => now()]);
    }
}
