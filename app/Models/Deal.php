<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Модель безопасной сделки (эскроу) между заказчиком и исполнителем.
 *
 * Жизненный цикл: in_progress → submitted → completed
 *                              ↘ disputed → completed | refunded
 *                 in_progress → refunded (исполнитель отказался)
 */
final class Deal
{
    private const BASE_SELECT = 'SELECT d.*, t.title AS task_title, c.name AS customer_name, f.name AS freelancer_name
        FROM deals d
        JOIN tasks t ON t.id = d.task_id
        JOIN users c ON c.id = d.customer_id
        JOIN users f ON f.id = d.freelancer_id';

    /**
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null Сделка с названием задачи и именами участников.
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(self::BASE_SELECT . ' WHERE d.id = ?', [$id]);
    }

    /**
     * @param int $taskId Задача.
     * @return array<string, mixed>|null Последняя сделка по задаче.
     */
    public static function findByTask(int $taskId): ?array
    {
        return Database::fetch(self::BASE_SELECT . ' WHERE d.task_id = ? ORDER BY d.id DESC LIMIT 1', [$taskId]);
    }

    /**
     * @param int $userId Участник сделки (заказчик или исполнитель).
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            self::BASE_SELECT . ' WHERE d.customer_id = ? OR d.freelancer_id = ? ORDER BY d.updated_at DESC, d.id DESC',
            [$userId, $userId]
        );
    }

    /**
     * @param string $status Фильтр по статусу (пусто — все).
     * @return array<int, array<string, mixed>> Сделки для администратора.
     */
    public static function adminList(string $status): array
    {
        if ($status !== '') {
            return Database::fetchAll(self::BASE_SELECT . ' WHERE d.status = ? ORDER BY d.updated_at DESC', [$status]);
        }
        return Database::fetchAll(self::BASE_SELECT . ' ORDER BY d.updated_at DESC');
    }

    /**
     * Атомарно меняет статус сделки, только если текущий статус входит в список допустимых.
     * Это защищает от гонок: два одновременных запроса не смогут дважды выплатить деньги.
     *
     * @param int                  $id      Сделка.
     * @param string[]             $from    Допустимые текущие статусы.
     * @param string               $to      Новый статус.
     * @param array<string, mixed> $extra   Дополнительные поля для обновления.
     * @return bool Был ли переход выполнен.
     */
    public static function transition(int $id, array $from, string $to, array $extra = []): bool
    {
        $data = ['status' => $to, 'updated_at' => now()] + $extra;
        $set = implode(', ', array_map(static fn ($c) => "$c = ?", array_keys($data)));
        $in = implode(', ', array_fill(0, count($from), '?'));
        return Database::execute(
            "UPDATE deals SET $set WHERE id = ? AND status IN ($in)",
            [...array_values($data), $id, ...$from]
        ) === 1;
    }

    /**
     * Сводные показатели для панели администратора.
     *
     * @return array{active: int, disputed: int, completed: int, escrow: int, fees: int, turnover: int}
     */
    public static function stats(): array
    {
        $row = Database::fetch(
            "SELECT
                SUM(CASE WHEN status IN ('in_progress','submitted') THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN status = 'disputed' THEN 1 ELSE 0 END) AS disputed,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status IN ('in_progress','submitted','disputed') THEN amount ELSE 0 END) AS escrow,
                SUM(CASE WHEN status = 'completed' THEN fee ELSE 0 END) AS fees,
                SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) AS turnover
             FROM deals"
        ) ?? [];
        return array_map('intval', array_merge(
            ['active' => 0, 'disputed' => 0, 'completed' => 0, 'escrow' => 0, 'fees' => 0, 'turnover' => 0],
            array_filter($row, static fn ($v) => $v !== null)
        ));
    }
}
