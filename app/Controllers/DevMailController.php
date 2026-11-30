<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;

/**
 * «Почтовый ящик разработчика»: просмотр писем, сохранённых драйвером log.
 * Доступен только при app.debug = true — на боевом сервере раздел возвращает 404.
 */
final class DevMailController extends Controller
{
    /**
     * Список последних писем.
     *
     * @return void
     */
    public function index(): void
    {
        $this->guard();
        $files = glob(BASE_PATH . '/storage/mail/*.eml') ?: [];
        rsort($files);
        $mails = [];
        foreach (array_slice($files, 0, 30) as $file) {
            $mails[] = $this->parse($file) + ['file' => basename($file)];
        }
        $this->view('dev/mail', ['title' => 'Почта (режим разработки)', 'mails' => $mails]);
    }

    /**
     * Разбирает .eml-файл на заголовки и HTML-тело.
     *
     * @param string $file Путь к файлу.
     * @return array{to: string, subject: string, date: string, html: string}
     */
    private function parse(string $file): array
    {
        [$head, $body] = explode("\r\n\r\n", (string) file_get_contents($file), 2) + ['', ''];
        $headers = [];
        foreach (explode("\r\n", $head) as $line) {
            [$name, $value] = array_pad(explode(': ', $line, 2), 2, '');
            $headers[$name] = $value;
        }
        return [
            'to'      => $headers['To'] ?? '',
            'subject' => mb_decode_mimeheader($headers['Subject'] ?? ''),
            'date'    => $headers['Date'] ?? '',
            'html'    => preg_match('#<body[^>]*>(.*)</body>#s', $html = (string) base64_decode($body), $m) ? $m[1] : $html,
        ];
    }

    /**
     * @return void
     * @throws HttpException 404 вне режима отладки.
     */
    private function guard(): void
    {
        if (!config('app.debug')) {
            throw new HttpException(404, 'Страница не найдена.');
        }
    }
}
