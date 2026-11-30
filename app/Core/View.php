<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Шаблонизатор на «чистом» PHP: шаблон рендерится внутрь общего макета (layout).
 */
final class View
{
    /**
     * Рендерит шаблон и возвращает готовый HTML.
     *
     * @param string               $template Путь к шаблону относительно app/Views без ".php", например "tasks/show".
     * @param array<string, mixed> $data     Переменные, доступные в шаблоне.
     * @param string|null          $layout   Макет из app/Views/layouts или null — без макета.
     * @return string
     */
    public static function render(string $template, array $data = [], ?string $layout = 'main'): string
    {
        $content = self::renderFile($template, $data);
        if ($layout === null) {
            return $content;
        }
        return self::renderFile('layouts/' . $layout, $data + ['content' => $content]);
    }

    /**
     * Подключает частичный шаблон (например, карточку задачи) из другого шаблона.
     *
     * @param string               $template Путь к шаблону.
     * @param array<string, mixed> $data     Переменные.
     * @return string
     */
    public static function partial(string $template, array $data = []): string
    {
        return self::renderFile($template, $data);
    }

    /**
     * @param string               $template Путь к шаблону.
     * @param array<string, mixed> $data     Переменные.
     * @return string
     * @throws RuntimeException Если файл шаблона отсутствует.
     */
    private static function renderFile(string $template, array $data): string
    {
        $file = BASE_PATH . '/app/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Шаблон $template не найден");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
