<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Модель отклика исполнителя на задачу.
 */
final class Proposal
{
    /**
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM proposals WHERE id = ?', [$id]);
    }

    /**
     * Отклики на задачу с рейтингом исполнителей (видны заказчику и администратору).
     *
     * @param int $taskId Задача.
     * @return array<int, array<string, mixed>>
     */
    public static function forTask(int $taskId): array
    {
        return Database::fetchAll(
            "SELECT p.*, u.name AS freelancer_name,
                    (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE target_id = u.id) AS rating,
                    (SELECT COUNT(*) FROM deals WHERE freelancer_id = u.id AND status = 'completed') AS completed_deals
             FROM proposals p JOIN users u ON u.id = p.freelancer_id
             WHERE p.task_id = ? AND p.status <> 'withdrawn'
             ORDER BY p.status = 'accepted' DESC, p.created_at ASC",
            [$taskId]
        );
    }

    /**
     * @param int $taskId       Задача.
     * @param int $freelancerId Исполнитель.
     * @return array<string, mixed>|null Отклик исполнителя на задачу.
     */
    public static function findByTaskAndFreelancer(int $taskId, int $freelancerId): ?array
    {
        return Database::fetch('SELECT * FROM proposals WHERE task_id = ? AND freelancer_id = ?', [$taskId, $freelancerId]);
    }

    /**
     * @param int $freelancerId Исполнитель.
     * @return array<int, array<string, mixed>> Отклики исполнителя с данными задач.
     */
    public static function byFreelancer(int $freelancerId): array
    {
        return Database::fetchAll(
            'SELECT p.*, t.title AS task_title, t.status AS task_status, t.budget AS task_budget
             FROM proposals p JOIN tasks t ON t.id = p.task_id
             WHERE p.freelancer_id = ? ORDER BY p.created_at DESC, p.id DESC',
            [$freelancerId]
        );
    }

    /**
     * @param int    $taskId       Задача.
     * @param int    $freelancerId Исполнитель.
     * @param int    $price        Предлагаемая цена в копейках.
     * @param int    $days         Срок выполнения в днях.
     * @param string $message      Сопроводительное письмо.
     * @return int Идентификатор отклика.
     */
    public static function create(int $taskId, int $freelancerId, int $price, int $days, string $message): int
    {
        return Database::insert('proposals', [
            'task_id'       => $taskId,
            'freelancer_id' => $freelancerId,
            'price'         => $price,
            'days'          => $days,
            'message'       => $message,
            'status'        => 'pending',
            'created_at'    => now(),
        ]);
    }

    /**
     * Повторная подача ранее отозванного отклика.
     *
     * @param int    $id      Идентификатор отклика.
     * @param int    $price   Цена в копейках.
     * @param int    $days    Срок в днях.
     * @param string $message Сообщение.
     * @return void
     */
    public static function resubmit(int $id, int $price, int $days, string $message): void
    {
        Database::update('proposals', $id, [
            'price' => $price, 'days' => $days, 'message' => $message, 'status' => 'pending', 'created_at' => now(),
        ]);
    }

    /**
     * Меняет статус отклика.
     *
     * @param int    $id     Идентификатор.
     * @param string $status Новый статус.
     * @return void
     */
    public static function setStatus(int $id, string $status): void
    {
        Database::update('proposals', $id, ['status' => $status]);
    }
}
