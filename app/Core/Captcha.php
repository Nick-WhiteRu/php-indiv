<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Графическая CAPTCHA на основе расширения GD: код хранится только в сессии,
 * одноразовый и действует ограниченное время.
 */
final class Captcha
{
    /** Символы без похожих пар (0/O, 1/I/l). */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const TTL = 600;

    /**
     * Генерирует новый код и выводит PNG-изображение.
     *
     * @return void
     */
    public static function output(): void
    {
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        Session::set('_captcha', ['code' => $code, 'expires' => time() + self::TTL]);

        // Рисуем текст мелким встроенным шрифтом, затем увеличиваем — шрифтовые файлы не нужны.
        $small = imagecreatetruecolor(75, 22);
        imagefill($small, 0, 0, imagecolorallocate($small, 245, 247, 252));
        for ($i = 0; $i < 5; $i++) {
            $color = imagecolorallocate($small, random_int(20, 90), random_int(20, 90), random_int(90, 160));
            imagestring($small, 5, 4 + $i * 14, random_int(1, 6), $code[$i], $color);
        }

        $image = imagecreatetruecolor(180, 54);
        imagecopyresampled($image, $small, 0, 0, 0, 0, 180, 54, 75, 22);
        for ($i = 0; $i < 6; $i++) {
            $noise = imagecolorallocate($image, random_int(120, 200), random_int(120, 200), random_int(120, 200));
            imageline($image, random_int(0, 180), random_int(0, 54), random_int(0, 180), random_int(0, 54), $noise);
        }
        for ($i = 0; $i < 250; $i++) {
            imagesetpixel($image, random_int(0, 179), random_int(0, 53), imagecolorallocate($image, random_int(100, 220), random_int(100, 220), random_int(100, 220)));
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        imagepng($image);
        imagedestroy($small);
        imagedestroy($image);
    }

    /**
     * Проверяет введённый код. После проверки код удаляется (одноразовость),
     * поэтому подобрать его повторными запросами нельзя.
     *
     * @param mixed $input Введённый пользователем текст.
     * @return bool
     */
    public static function verify(mixed $input): bool
    {
        $stored = Session::get('_captcha');
        Session::remove('_captcha');
        if (!is_array($stored) || !is_string($input) || $stored['expires'] < time()) {
            return false;
        }
        return hash_equals($stored['code'], strtoupper(trim($input)));
    }
}
