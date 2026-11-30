<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Модель категории задач.
 */
final class Category
{
    /**
     * @return array<int, array<string, mixed>> Все категории по алфавиту.
     */
    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM categories ORDER BY name');
    }

    /**
     * Категории с количеством открытых задач (для главной страницы и админки).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function withCounts(): array
    {
        return Database::fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM tasks t WHERE t.category_id = c.id AND t.status = 'open') AS open_tasks,
                    (SELECT COUNT(*) FROM tasks t WHERE t.category_id = c.id) AS total_tasks
             FROM categories c ORDER BY open_tasks DESC, c.name"
        );
    }

    /**
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    /**
     * @param string $name        Название.
     * @param string $description Описание.
     * @return int Идентификатор.
     */
    public static function create(string $name, string $description): int
    {
        return Database::insert('categories', ['name' => $name, 'description' => $description, 'created_at' => now()]);
    }

    /**
     * @param int    $id          Идентификатор.
     * @param string $name        Название.
     * @param string $description Описание.
     * @return void
     */
    public static function update(int $id, string $name, string $description): void
    {
        Database::update('categories', $id, ['name' => $name, 'description' => $description]);
    }

    /**
     * Удаляет категорию, если в ней нет задач.
     *
     * @param int $id Идентификатор.
     * @return bool false — в категории есть задачи.
     */
    public static function delete(int $id): bool
    {
        if ((int) Database::value('SELECT COUNT(*) FROM tasks WHERE category_id = ?', [$id]) > 0) {
            return false;
        }
        Database::execute('DELETE FROM categories WHERE id = ?', [$id]);
        return true;
    }
}
