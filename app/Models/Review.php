<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Отзывы заказчиков об исполнителях (оставляются только по завершённой сделке).
 */
final class Review
{
    /**
     * @param int $targetId Исполнитель.
     * @return array<int, array<string, mixed>> Отзывы о пользователе.
     */
    public static function forUser(int $targetId): array
    {
        return Database::fetchAll(
            'SELECT r.*, a.name AS author_name, t.title AS task_title
             FROM reviews r
             JOIN users a ON a.id = r.author_id
             JOIN deals d ON d.id = r.deal_id
             JOIN tasks t ON t.id = d.task_id
             WHERE r.target_id = ? ORDER BY r.created_at DESC',
            [$targetId]
        );
    }

    /**
     * @param int $dealId Сделка.
     * @return array<string, mixed>|null Отзыв по сделке.
     */
    public static function findByDeal(int $dealId): ?array
    {
        return Database::fetch('SELECT * FROM reviews WHERE deal_id = ?', [$dealId]);
    }

    /**
     * @param int    $dealId   Сделка.
     * @param int    $authorId Автор (заказчик).
     * @param int    $targetId Исполнитель.
     * @param int    $rating   Оценка 1–5.
     * @param string $comment  Текст отзыва.
     * @return int Идентификатор отзыва.
     */
    public static function create(int $dealId, int $authorId, int $targetId, int $rating, string $comment): int
    {
        return Database::insert('reviews', [
            'deal_id'    => $dealId,
            'author_id'  => $authorId,
            'target_id'  => $targetId,
            'rating'     => $rating,
            'comment'    => $comment,
            'created_at' => now(),
        ]);
    }
}
