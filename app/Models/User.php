<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Модель пользователя (заказчик, исполнитель или администратор).
 */
final class User
{
    public const ROLES = ['customer', 'freelancer', 'admin'];

    /**
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /**
     * @param string $email Адрес электронной почты (без учёта регистра).
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    /**
     * Создаёт пользователя. Пароль хешируется алгоритмом bcrypt/Argon2 (password_hash),
     * в базе никогда не хранится открытый текст.
     *
     * @param array{name: string, email: string, password: string, role: string, about?: string, skills?: string} $data
     * @return int Идентификатор нового пользователя.
     */
    public static function create(array $data): int
    {
        return Database::insert('users', [
            'name'          => $data['name'],
            'email'         => mb_strtolower($data['email']),
            'password_hash' => self::hashPassword($data['password']),
            'role'          => $data['role'],
            'balance'       => 0,
            'about'         => $data['about'] ?? null,
            'skills'        => $data['skills'] ?? null,
            'is_blocked'    => 0,
            'created_at'    => now(),
        ]);
    }

    /**
     * Хеширует пароль самым сильным доступным алгоритмом.
     * Соль генерируется автоматически и хранится внутри хеша.
     *
     * @param string $password Пароль в открытом виде.
     * @return string Хеш пароля.
     */
    public static function hashPassword(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    /**
     * Проверяет пароль и при необходимости перехеширует его более сильным алгоритмом.
     *
     * @param array<string, mixed> $user     Запись пользователя.
     * @param string               $password Введённый пароль.
     * @return bool
     */
    public static function verifyPassword(array $user, string $password): bool
    {
        if (!password_verify($password, (string) $user['password_hash'])) {
            return false;
        }
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        if (password_needs_rehash((string) $user['password_hash'], $algo)) {
            self::updatePassword((int) $user['id'], $password);
        }
        return true;
    }

    /**
     * @param int    $id       Идентификатор пользователя.
     * @param string $password Новый пароль в открытом виде.
     * @return void
     */
    public static function updatePassword(int $id, string $password): void
    {
        Database::update('users', $id, ['password_hash' => self::hashPassword($password)]);
    }

    /**
     * @param int                  $id   Идентификатор.
     * @param array<string, mixed> $data Изменяемые поля.
     * @return void
     */
    public static function update(int $id, array $data): void
    {
        if (isset($data['email'])) {
            $data['email'] = mb_strtolower($data['email']);
        }
        Database::update('users', $id, $data);
    }

    /**
     * @param int $id Идентификатор.
     * @return void
     */
    public static function touchLogin(int $id): void
    {
        Database::update('users', $id, ['last_login_at' => now()]);
    }

    /**
     * Удаляет пользователя. Связанные сделки и транзакции защищены внешними ключами (RESTRICT).
     *
     * @param int $id Идентификатор.
     * @return bool false — если удаление запрещено связанными данными.
     */
    public static function delete(int $id): bool
    {
        $linked = (int) Database::value(
            'SELECT (SELECT COUNT(*) FROM tasks WHERE customer_id = ?) + (SELECT COUNT(*) FROM deals WHERE customer_id = ? OR freelancer_id = ?)
                  + (SELECT COUNT(*) FROM transactions WHERE user_id = ?)',
            [$id, $id, $id, $id]
        );
        if ($linked > 0) {
            return false;
        }
        Database::execute('DELETE FROM users WHERE id = ?', [$id]);
        return true;
    }

    /**
     * Поиск пользователей для панели администратора.
     *
     * @param string $search Строка поиска по имени или e-mail.
     * @param string $role   Фильтр по роли (пусто — все).
     * @return array<int, array<string, mixed>>
     */
    public static function search(string $search, string $role): array
    {
        $sql = 'SELECT * FROM users WHERE 1 = 1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (' . Database::lower('name') . ' LIKE ? OR email LIKE ?)';
            $like = '%' . mb_strtolower($search) . '%';
            array_push($params, $like, $like);
        }
        if (in_array($role, self::ROLES, true)) {
            $sql .= ' AND role = ?';
            $params[] = $role;
        }
        return Database::fetchAll($sql . ' ORDER BY id DESC', $params);
    }

    /**
     * Публичный профиль исполнителя с рейтингом и статистикой.
     *
     * @param int $id Идентификатор.
     * @return array<string, mixed>|null
     */
    public static function profile(int $id): ?array
    {
        return Database::fetch(
            "SELECT u.id, u.name, u.role, u.about, u.skills, u.created_at,
                    (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE target_id = u.id) AS rating,
                    (SELECT COUNT(*) FROM reviews WHERE target_id = u.id) AS reviews_count,
                    (SELECT COUNT(*) FROM deals WHERE freelancer_id = u.id AND status = 'completed') AS completed_deals,
                    (SELECT COUNT(*) FROM tasks WHERE customer_id = u.id) AS tasks_count
             FROM users u WHERE u.id = ? AND u.is_blocked = 0",
            [$id]
        );
    }

    /**
     * Лучшие исполнители для главной страницы.
     *
     * @param int $limit Количество.
     * @return array<int, array<string, mixed>>
     */
    public static function topFreelancers(int $limit = 4): array
    {
        return Database::fetchAll(
            "SELECT u.id, u.name, u.skills,
                    COALESCE((SELECT ROUND(AVG(rating), 1) FROM reviews WHERE target_id = u.id), 0) AS rating,
                    (SELECT COUNT(*) FROM deals WHERE freelancer_id = u.id AND status = 'completed') AS completed_deals
             FROM users u
             WHERE u.role = 'freelancer' AND u.is_blocked = 0
             ORDER BY rating DESC, completed_deals DESC, u.id ASC
             LIMIT ?",
            [$limit]
        );
    }

    /**
     * @param string $role Роль.
     * @return int Количество активных пользователей с ролью.
     */
    public static function countByRole(string $role): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM users WHERE role = ? AND is_blocked = 0', [$role]);
    }
}
