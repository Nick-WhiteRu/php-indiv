<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Хранилище параметров конфигурации приложения.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    /**
     * Загружает конфигурацию из PHP-файла, возвращающего массив.
     *
     * @param string $file Абсолютный путь к файлу конфигурации.
     * @return void
     */
    public static function load(string $file): void
    {
        self::$items = require $file;
    }

    /**
     * Возвращает значение по «точечному» ключу (например, "mail.smtp.host").
     *
     * @param string $key     Ключ.
     * @param mixed  $default Значение, если ключ отсутствует.
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    /**
     * Устанавливает значение параметра во время выполнения (используется в тестах и установщике).
     *
     * @param string $key   Ключ верхнего и второго уровня, например "db.driver".
     * @param mixed  $value Новое значение.
     * @return void
     */
    public static function set(string $key, mixed $value): void
    {
        $ref = &self::$items;
        foreach (explode('.', $key) as $segment) {
            $ref = &$ref[$segment];
        }
        $ref = $value;
    }
}
