<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Учёт неудачных попыток входа для защиты от подбора пароля (brute force).
 */
final class LoginAttempt
{
    /**
     * @param string $email E-mail, под которым пытались войти.
     * @param string $ip    IP-адрес клиента.
     * @return int Число неудачных попыток за окно блокировки.
     */
    public static function recentCount(string $email, string $ip): int
    {
        $since = date('Y-m-d H:i:s', time() - 60 * (int) config('security.lockout_minutes', 15));
        return (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > ?',
            [mb_strtolower($email), $ip, $since]
        );
    }

    /**
     * @param string $email E-mail.
     * @param string $ip    IP-адрес.
     * @return void
     */
    public static function record(string $email, string $ip): void
    {
        Database::insert('login_attempts', ['email' => mb_strtolower($email), 'ip' => $ip, 'attempted_at' => now()]);
    }

    /**
     * Сбрасывает счётчик после успешного входа или смены пароля.
     *
     * @param string $email E-mail.
     * @return void
     */
    public static function clear(string $email): void
    {
        Database::execute('DELETE FROM login_attempts WHERE email = ?', [mb_strtolower($email)]);
    }
}
