<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Отправка электронной почты. Драйвер задаётся в config/config.php (mail.driver):
 *  - log  — письмо сохраняется в storage/mail/*.eml (режим разработки);
 *  - mail — функция mail() PHP (нужен настроенный sendmail);
 *  - smtp — встроенный SMTP-клиент с поддержкой SSL/STARTTLS и AUTH LOGIN.
 */
final class Mailer
{
    /**
     * Отправляет письмо в формате HTML.
     *
     * @param string $to      Адрес получателя.
     * @param string $subject Тема письма.
     * @param string $html    HTML-текст письма.
     * @return bool Успешна ли отправка.
     */
    public static function send(string $to, string $subject, string $html): bool
    {
        $from = (string) config('mail.from');
        $fromName = (string) config('mail.from_name');
        $headers = [
            'Date' => date('r'),
            'From' => self::encodeHeader($fromName) . " <$from>",
            'To' => $to,
            'Subject' => self::encodeHeader($subject),
            'Message-ID' => '<' . bin2hex(random_bytes(8)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
        ];
        $body = chunk_split(base64_encode($html));

        try {
            return match (config('mail.driver')) {
                'smtp' => self::sendSmtp($from, $to, $headers, $body),
                'mail' => mail($to, $headers['Subject'], $body, self::headersToString(array_diff_key($headers, ['To' => 1, 'Subject' => 1]))),
                default => self::saveToFile($headers, $body),
            };
        } catch (\Throwable $e) {
            error_log('Mailer: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Кодирует заголовок с кириллицей по RFC 2047.
     *
     * @param string $value Текст заголовка.
     * @return string
     */
    private static function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    /**
     * @param array<string, string> $headers Заголовки.
     * @return string Заголовки, разделённые CRLF.
     */
    private static function headersToString(array $headers): string
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = "$name: $value";
        }
        return implode("\r\n", $lines);
    }

    /**
     * Сохраняет письмо в файл .eml (открывается любым почтовым клиентом).
     *
     * @param array<string, string> $headers Заголовки.
     * @param string                $body    Тело письма в base64.
     * @return bool
     */
    private static function saveToFile(array $headers, string $body): bool
    {
        $dir = BASE_PATH . '/storage/mail';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $file = sprintf('%s/%s_%s.eml', $dir, date('Ymd_His'), bin2hex(random_bytes(3)));
        return file_put_contents($file, self::headersToString($headers) . "\r\n\r\n" . $body) !== false;
    }

    /**
     * Минимальный SMTP-клиент (RFC 5321) без сторонних библиотек.
     *
     * @param string                $from    Адрес отправителя.
     * @param string                $to      Адрес получателя.
     * @param array<string, string> $headers Заголовки.
     * @param string                $body    Тело письма.
     * @return bool
     * @throws RuntimeException При ошибке соединения или отказе сервера.
     */
    private static function sendSmtp(string $from, string $to, array $headers, string $body): bool
    {
        $cfg = (array) config('mail.smtp');
        $host = ($cfg['encryption'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $cfg['port'];
        $socket = stream_socket_client($host, $errno, $errstr, (int) $cfg['timeout']);
        if ($socket === false) {
            throw new RuntimeException("SMTP: не удалось подключиться ($errstr)");
        }
        stream_set_timeout($socket, (int) $cfg['timeout']);

        $talk = static function (?string $command, int $expect) use ($socket): string {
            if ($command !== null) {
                fwrite($socket, $command . "\r\n");
            }
            $response = '';
            while (($line = fgets($socket, 515)) !== false) {
                $response .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break; // последняя строка многострочного ответа
                }
            }
            if ((int) substr($response, 0, 3) !== $expect) {
                throw new RuntimeException('SMTP: неожиданный ответ сервера: ' . trim($response));
            }
            return $response;
        };

        $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
        $talk(null, 220);
        $talk($ehlo, 250);
        if ($cfg['encryption'] === 'tls') {
            $talk('STARTTLS', 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('SMTP: не удалось включить TLS');
            }
            $talk($ehlo, 250);
        }
        if ($cfg['username'] !== '') {
            $talk('AUTH LOGIN', 334);
            $talk(base64_encode((string) $cfg['username']), 334);
            $talk(base64_encode((string) $cfg['password']), 235);
        }
        $talk("MAIL FROM:<$from>", 250);
        $talk("RCPT TO:<$to>", 250);
        $talk('DATA', 354);
        // Строки, начинающиеся с точки, удваиваются (dot-stuffing), чтобы не оборвать DATA.
        $data = preg_replace('/^\./m', '..', self::headersToString($headers) . "\r\n\r\n" . $body);
        $talk($data . "\r\n.", 250);
        $talk('QUIT', 221);
        fclose($socket);
        return true;
    }
}
