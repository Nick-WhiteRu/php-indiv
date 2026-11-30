<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Базовый контроллер с общими вспомогательными методами.
 */
abstract class Controller
{
    /**
     * Отправляет пользователю HTML-страницу.
     *
     * @param string               $template Шаблон относительно app/Views.
     * @param array<string, mixed> $data     Данные для шаблона.
     * @param int                  $status   HTTP-код ответа.
     * @return void
     */
    protected function view(string $template, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        echo View::render($template, $data);
    }

    /**
     * Возвращает пользователя на форму с ошибками и введёнными данными.
     *
     * @param string                $path   Путь формы.
     * @param array<string, string> $errors Ошибки валидации.
     * @param array<string, mixed>  $query  GET-параметры пути.
     * @return never
     */
    protected function backWithErrors(string $path, array $errors, array $query = []): never
    {
        Session::withErrors($errors, $_POST);
        Session::flash('error', 'Форма заполнена с ошибками. Исправьте отмеченные поля.');
        redirect($path, $query);
    }

    /**
     * Строковое значение из POST, очищенное от пробелов по краям.
     *
     * @param string $key Имя поля.
     * @return string
     */
    protected function input(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Строковое значение из GET-параметров.
     *
     * @param string $key Имя параметра.
     * @return string
     */
    protected function query(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Прерывает выполнение с ошибкой 404, если запись не найдена.
     *
     * @param array<string, mixed>|null $record Запись из БД.
     * @param string                    $message Сообщение об ошибке.
     * @return array<string, mixed> Та же запись, если она существует.
     * @throws HttpException
     */
    protected function findOr404(?array $record, string $message = 'Запись не найдена.'): array
    {
        if ($record === null) {
            throw new HttpException(404, $message);
        }
        return $record;
    }
}
