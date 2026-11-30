<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Сообщения в переписке по сделке и системные записи хронологии
 * (служат доказательной базой при арбитраже).
 */
final class DealMessage
{
    /**
     * @param int $dealId Сделка.
     * @return array<int, array<string, mixed>> Сообщения в хронологическом порядке.
     */
    public static function forDeal(int $dealId): array
    {
        return Database::fetchAll(
            'SELECT m.*, u.name AS author_name, u.role AS author_role
             FROM deal_messages m LEFT JOIN users u ON u.id = m.user_id
             WHERE m.deal_id = ? ORDER BY m.created_at ASC, m.id ASC',
            [$dealId]
        );
    }

    /**
     * @param int      $dealId Сделка.
     * @param int|null $userId Автор (null — системное сообщение).
     * @param string   $body   Текст.
     * @return int Идентификатор сообщения.
     */
    public static function add(int $dealId, ?int $userId, string $body): int
    {
        return Database::insert('deal_messages', [
            'deal_id'    => $dealId,
            'user_id'    => $userId,
            'body'       => $body,
            'is_system'  => $userId === null ? 1 : 0,
            'created_at' => now(),
        ]);
    }
}
