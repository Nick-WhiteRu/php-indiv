<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Модель задачи (заказа), публикуемой заказчиком.
 */
final class Task
{
    public const TYPES = ['micro', 'project'];
    public const STATUSES = ['open', 'in_progress', 'completed', 'cancelled'];

    /** Общая часть SELECT с данными категории, автора и количеством откликов. */
    private const BASE_SELECT = "SELECT t.*, c.name AS category_name, u.name AS customer_name,
            (SELECT COUNT(*) FROM proposals p WHERE p.task_id = t.id AND p.status <> 'withdrawn') AS proposals_count
        FROM tasks t
        JOIN categories c ON c.id = t.category_id
        JOIN users u ON u.id = t.customer_id";

    /**
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null Задача с названием категории и именем заказчика.
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(self::BASE_SELECT . ' WHERE t.id = ?', [$id]);
    }

    /**
     * @param int                  $customerId Автор задачи.
     * @param array<string, mixed> $data       Проверенные данные формы.
     * @return int Идентификатор задачи.
     */
    public static function create(int $customerId, array $data): int
    {
        return Database::insert('tasks', [
            'customer_id' => $customerId,
            'category_id' => (int) $data['category_id'],
            'title'       => $data['title'],
            'description' => $data['description'],
            'task_type'   => $data['task_type'],
            'budget'      => to_cents($data['budget']),
            'deadline'    => $data['deadline'],
            'is_urgent'   => !empty($data['is_urgent']) ? 1 : 0,
            'skills'      => $data['skills'] !== '' ? $data['skills'] : null,
            'status'      => 'open',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    /**
     * @param int                  $id   Идентификатор.
     * @param array<string, mixed> $data Изменяемые поля (уже в формате БД).
     * @return void
     */
    public static function update(int $id, array $data): void
    {
        Database::update('tasks', $id, $data + ['updated_at' => now()]);
    }

    /**
     * Удаляет задачу (вместе с откликами), если по ней не было сделок.
     *
     * @param int $id Идентификатор.
     * @return bool false — по задаче есть сделка, удаление запрещено.
     */
    public static function delete(int $id): bool
    {
        if ((int) Database::value('SELECT COUNT(*) FROM deals WHERE task_id = ?', [$id]) > 0) {
            return false;
        }
        Database::execute('DELETE FROM tasks WHERE id = ?', [$id]);
        return true;
    }

    /**
     * Поиск задач по набору критериев с постраничным выводом.
     * Все значения передаются через плейсхолдеры, порядок сортировки — только из белого списка.
     *
     * @param array<string, string> $filters q, category, type, budget_min, budget_max, urgent, status, sort.
     * @param int                   $page    Номер страницы (с 1).
     * @param int                   $perPage Записей на странице.
     * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int}
     */
    public static function search(array $filters, int $page = 1, int $perPage = 10): array
    {
        $where = [];
        $params = [];

        if (($filters['q'] ?? '') !== '') {
            $where[] = '(' . Database::lower('t.title') . ' LIKE ? OR ' . Database::lower('t.description') . ' LIKE ? OR '
                . Database::lower('t.skills') . ' LIKE ?)';
            $like = '%' . mb_strtolower($filters['q']) . '%';
            array_push($params, $like, $like, $like);
        }
        if ((int) ($filters['category'] ?? 0) > 0) {
            $where[] = 't.category_id = ?';
            $params[] = (int) $filters['category'];
        }
        if (in_array($filters['type'] ?? '', self::TYPES, true)) {
            $where[] = 't.task_type = ?';
            $params[] = $filters['type'];
        }
        if (is_numeric($filters['budget_min'] ?? '')) {
            $where[] = 't.budget >= ?';
            $params[] = to_cents($filters['budget_min']);
        }
        if (is_numeric($filters['budget_max'] ?? '')) {
            $where[] = 't.budget <= ?';
            $params[] = to_cents($filters['budget_max']);
        }
        if (!empty($filters['urgent'])) {
            $where[] = 't.is_urgent = 1';
        }
        $status = $filters['status'] ?? 'open';
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 't.status = ?';
            $params[] = $status;
        }

        $order = match ($filters['sort'] ?? 'new') {
            'budget_desc' => 't.budget DESC',
            'budget_asc'  => 't.budget ASC',
            'deadline'    => 't.deadline ASC',
            default       => 't.created_at DESC',
        };

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) Database::value('SELECT COUNT(*) FROM tasks t' . $whereSql, $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $items = Database::fetchAll(
            self::BASE_SELECT . $whereSql . " ORDER BY t.is_urgent DESC, $order, t.id DESC LIMIT ? OFFSET ?",
            [...$params, $perPage, ($page - 1) * $perPage]
        );

        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /**
     * @param int $limit Количество.
     * @return array<int, array<string, mixed>> Последние открытые задачи.
     */
    public static function latestOpen(int $limit = 6): array
    {
        return Database::fetchAll(self::BASE_SELECT . " WHERE t.status = 'open' ORDER BY t.created_at DESC, t.id DESC LIMIT ?", [$limit]);
    }

    /**
     * @param int $customerId Заказчик.
     * @return array<int, array<string, mixed>> Задачи заказчика.
     */
    public static function byCustomer(int $customerId): array
    {
        return Database::fetchAll(self::BASE_SELECT . ' WHERE t.customer_id = ? ORDER BY t.created_at DESC, t.id DESC', [$customerId]);
    }

    /**
     * Все задачи для администратора с фильтром по статусу и поиском.
     *
     * @param string $search Строка поиска.
     * @param string $status Статус (пусто — все).
     * @return array<int, array<string, mixed>>
     */
    public static function adminList(string $search, string $status): array
    {
        $sql = self::BASE_SELECT . ' WHERE 1 = 1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND ' . Database::lower('t.title') . ' LIKE ?';
            $params[] = '%' . mb_strtolower($search) . '%';
        }
        if (in_array($status, self::STATUSES, true)) {
            $sql .= ' AND t.status = ?';
            $params[] = $status;
        }
        return Database::fetchAll($sql . ' ORDER BY t.id DESC', $params);
    }

    /**
     * @param string $status Статус.
     * @return int Количество задач с этим статусом.
     */
    public static function countByStatus(string $status): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM tasks WHERE status = ?', [$status]);
    }
}
