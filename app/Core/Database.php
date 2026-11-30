<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Обёртка над PDO: одно соединение на запрос, подготовленные выражения
 * для всех запросов (защита от SQL-инъекций) и поддержка MySQL и SQLite.
 */
final class Database
{
    private static ?PDO $pdo = null;

    /**
     * Возвращает (и при первом вызове создаёт) соединение с БД.
     *
     * @return PDO
     */
    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (self::driver() === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                config('db.host'),
                config('db.port'),
                config('db.database'),
                config('db.charset')
            );
            self::$pdo = new PDO($dsn, (string) config('db.username'), (string) config('db.password'), $options);
        } else {
            self::$pdo = new PDO('sqlite:' . config('db.sqlite_path'), null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo->exec('PRAGMA journal_mode = WAL');
            // Встроенная функция LOWER() в SQLite не понимает кириллицу,
            // поэтому регистрируем свою на основе mb_strtolower().
            self::$pdo->sqliteCreateFunction('ulower', static fn ($v) => $v === null ? null : mb_strtolower((string) $v), 1);
        }

        return self::$pdo;
    }

    /**
     * Имя используемого драйвера СУБД.
     *
     * @return string "mysql" или "sqlite".
     */
    public static function driver(): string
    {
        return config('db.driver') === 'mysql' ? 'mysql' : 'sqlite';
    }

    /**
     * Сбрасывает соединение (нужно установщику после смены настроек).
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$pdo = null;
    }

    /**
     * Готовит и выполняет запрос, привязывая параметры с учётом их типов.
     *
     * @param string            $sql    SQL с плейсхолдерами ? или :name.
     * @param array<int|string, mixed> $params Значения параметров.
     * @return PDOStatement
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : (str_starts_with($key, ':') ? $key : ':' . $key);
            $type = match (true) {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $stmt->bindValue($name, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    /**
     * Возвращает все строки результата.
     *
     * @param string $sql    SQL-запрос.
     * @param array<int|string, mixed> $params Параметры.
     * @return array<int, array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Возвращает первую строку результата или null.
     *
     * @param string $sql    SQL-запрос.
     * @param array<int|string, mixed> $params Параметры.
     * @return array<string, mixed>|null
     */
    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Возвращает значение первого столбца первой строки.
     *
     * @param string $sql    SQL-запрос.
     * @param array<int|string, mixed> $params Параметры.
     * @return mixed
     */
    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::query($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * Выполняет запрос на изменение данных.
     *
     * @param string $sql    SQL-запрос.
     * @param array<int|string, mixed> $params Параметры.
     * @return int Количество затронутых строк.
     */
    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    /**
     * Вставляет запись в таблицу.
     *
     * @param string               $table Имя таблицы (задаётся только в коде, не пользователем).
     * @param array<string, mixed> $data  Ассоциативный массив «столбец => значение».
     * @return int Идентификатор новой записи.
     */
    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', array_fill(0, count($columns), '?'))
        );
        self::query($sql, array_values($data));
        return (int) self::connection()->lastInsertId();
    }

    /**
     * Обновляет запись по первичному ключу id.
     *
     * @param string               $table Имя таблицы.
     * @param int                  $id    Идентификатор записи.
     * @param array<string, mixed> $data  Изменяемые столбцы.
     * @return int Количество обновлённых строк.
     */
    public static function update(string $table, int $id, array $data): int
    {
        $set = implode(', ', array_map(static fn ($c) => "$c = ?", array_keys($data)));
        return self::execute("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
    }

    /**
     * Выполняет функцию внутри транзакции: при исключении все изменения откатываются.
     *
     * @template T
     * @param callable(): T $callback Действия, которые должны выполниться атомарно.
     * @return T Результат функции.
     * @throws Throwable Исключение, возникшее внутри функции.
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Выражение для регистронезависимого поиска LIKE, корректно работающее с кириллицей.
     * Значение параметра при этом нужно привести к нижнему регистру через mb_strtolower().
     *
     * @param string $column Имя столбца.
     * @return string SQL-фрагмент.
     */
    public static function lower(string $column): string
    {
        return self::driver() === 'sqlite' ? "ulower($column)" : "LOWER($column)";
    }
}
