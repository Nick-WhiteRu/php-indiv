<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Исключение, которое преобразуется в HTTP-ответ с кодом ошибки (403, 404, 405, 500).
 */
final class HttpException extends RuntimeException
{
    /**
     * @param int    $status  HTTP-код ответа.
     * @param string $message Сообщение для пользователя.
     */
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }
}
