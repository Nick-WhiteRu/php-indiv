<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Журнал движения денежных средств (каждое изменение баланса оставляет запись).
 */
final class Transaction
{
    /**
     * @param int $userId Пользователь.
     * @return array<int, array<string, mixed>> Операции пользователя, новые сверху.
     */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC', [$userId]);
    }

    /**
     * @param string $type Фильтр по типу операции (пусто — все).
     * @return array<int, array<string, mixed>> Все операции для администратора.
     */
    public static function adminList(string $type): array
    {
        $sql = 'SELECT tr.*, u.name AS user_name, u.email AS user_email FROM transactions tr JOIN users u ON u.id = tr.user_id';
        if ($type !== '') {
            return Database::fetchAll($sql . ' WHERE tr.type = ? ORDER BY tr.id DESC LIMIT 500', [$type]);
        }
        return Database::fetchAll($sql . ' ORDER BY tr.id DESC LIMIT 500');
    }

    /**
     * @param int      $userId       Пользователь.
     * @param string   $type         Тип операции.
     * @param int      $amount       Сумма в копейках со знаком (+ приход, − расход).
     * @param int      $balanceAfter Баланс после операции.
     * @param string   $description  Описание.
     * @param int|null $dealId       Связанная сделка.
     * @return int Идентификатор записи.
     */
    public static function create(int $userId, string $type, int $amount, int $balanceAfter, string $description, ?int $dealId = null): int
    {
        return Database::insert('transactions', [
            'user_id'       => $userId,
            'deal_id'       => $dealId,
            'type'          => $type,
            'amount'        => $amount,
            'balance_after' => $balanceAfter,
            'description'   => $description,
            'created_at'    => now(),
        ]);
    }
}
