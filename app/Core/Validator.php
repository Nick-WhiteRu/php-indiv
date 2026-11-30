<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Серверная валидация данных форм. Правила задаются массивом строк:
 *
 *   $v = new Validator($_POST);
 *   $v->field('email', 'E-mail', ['required', 'email', 'max:120', 'unique:users,email']);
 *   if ($v->fails()) { ... $v->errors() ... }
 *
 * Поддерживаемые правила: required, email, min:N, max:N (длина строки), int, numeric,
 * between:A,B (числовое значение), in:a,b,c, date, after_or_today, regex:/.../,
 * confirmed, password, unique:table,column[,exceptId], exists:table,column, no_html.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $clean = [];

    /**
     * @param array<string, mixed> $data Проверяемые данные (обычно $_POST).
     */
    public function __construct(private readonly array $data)
    {
    }

    /**
     * Проверяет одно поле по набору правил. Для поля сохраняется только первая ошибка.
     *
     * @param string   $field Имя поля.
     * @param string   $label Название поля для сообщения об ошибке.
     * @param string[] $rules Правила.
     * @return self
     */
    public function field(string $field, string $label, array $rules): self
    {
        $raw = $this->data[$field] ?? '';
        $value = is_string($raw) ? trim($raw) : (is_scalar($raw) ? (string) $raw : '');
        if (!is_scalar($raw) && $raw !== null && $raw !== '') {
            $this->errors[$field] = "Поле «{$label}» имеет неверный формат.";
            return $this;
        }
        $this->clean[$field] = $value;

        foreach ($rules as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            if ($value === '' && $name !== 'required') {
                continue; // необязательное пустое поле не проверяется остальными правилами
            }
            $error = $this->check($name, $arg, $value, $field, $label);
            if ($error !== null) {
                $this->errors[$field] = $error;
                break;
            }
        }
        return $this;
    }

    /**
     * Добавляет произвольную ошибку (например, после проверки CAPTCHA).
     *
     * @param string $field   Имя поля.
     * @param string $message Текст ошибки.
     * @return self
     */
    public function addError(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    /**
     * @return bool Есть ли ошибки.
     */
    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<string, string> Ошибки по полям.
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, string> Проверенные и обрезанные значения полей.
     */
    public function validated(): array
    {
        return $this->clean;
    }

    /**
     * Проверяет значение по одному правилу.
     *
     * @param string      $rule  Имя правила.
     * @param string|null $arg   Аргумент правила.
     * @param string      $value Значение поля.
     * @param string      $field Имя поля.
     * @param string      $label Название поля.
     * @return string|null Текст ошибки или null, если проверка пройдена.
     */
    private function check(string $rule, ?string $arg, string $value, string $field, string $label): ?string
    {
        $len = mb_strlen($value);
        return match ($rule) {
            'required' => $value === '' ? "Заполните поле «{$label}»." : null,
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Введите корректный адрес электронной почты.',
            'min' => $len < (int) $arg ? "Поле «{$label}» должно содержать не менее {$arg} символов." : null,
            'max' => $len > (int) $arg ? "Поле «{$label}» должно содержать не более {$arg} символов." : null,
            'int' => preg_match('/^-?\d+$/', $value) ? null : "Поле «{$label}» должно быть целым числом.",
            'numeric' => is_numeric(str_replace(',', '.', $value)) ? null : "Поле «{$label}» должно быть числом.",
            'between' => $this->between($value, (string) $arg, $label),
            'in' => in_array($value, explode(',', (string) $arg), true) ? null : "Выберите допустимое значение поля «{$label}».",
            'date' => $this->isDate($value) ? null : "Поле «{$label}» должно содержать дату в формате ГГГГ-ММ-ДД.",
            'after_or_today' => $this->isDate($value) && $value >= date('Y-m-d') ? null : "Дата в поле «{$label}» не может быть в прошлом.",
            'regex' => preg_match((string) $arg, $value) ? null : "Поле «{$label}» содержит недопустимые символы.",
            'confirmed' => $value === (string) ($this->data[$field . '_confirmation'] ?? '') ? null : 'Пароли не совпадают.',
            'password' => preg_match('/^(?=.*\p{L})(?=.*\d).{8,72}$/u', $value)
                ? null : 'Пароль должен быть длиной 8–72 символа и содержать хотя бы одну букву и одну цифру.',
            'no_html' => $value !== strip_tags($value) ? "Поле «{$label}» не должно содержать HTML-теги." : null,
            'unique' => $this->unique($value, (string) $arg) ? null : "Такое значение поля «{$label}» уже используется.",
            'exists' => $this->exists($value, (string) $arg) ? null : "Выбранное значение поля «{$label}» не существует.",
            default => null,
        };
    }

    /**
     * @param string $value Значение.
     * @param string $arg   "мин,макс".
     * @param string $label Название поля.
     * @return string|null
     */
    private function between(string $value, string $arg, string $label): ?string
    {
        [$min, $max] = array_map('floatval', explode(',', $arg));
        $number = str_replace(',', '.', $value);
        if (!is_numeric($number)) {
            return "Поле «{$label}» должно быть числом.";
        }
        return ((float) $number < $min || (float) $number > $max)
            ? sprintf('Значение поля «%s» должно быть от %s до %s.', $label, number_format($min, 0, ',', ' '), number_format($max, 0, ',', ' '))
            : null;
    }

    /**
     * @param string $value Строка даты.
     * @return bool Является ли строка реальной датой ГГГГ-ММ-ДД.
     */
    private function isDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    /**
     * @param string $value Значение.
     * @param string $arg   "таблица,столбец[,id исключаемой записи]".
     * @return bool Значение не встречается в таблице.
     */
    private function unique(string $value, string $arg): bool
    {
        $parts = explode(',', $arg);
        [$table, $column] = $parts;
        $sql = "SELECT COUNT(*) FROM $table WHERE $column = ?";
        $params = [$value];
        if (isset($parts[2])) {
            $sql .= ' AND id <> ?';
            $params[] = (int) $parts[2];
        }
        return (int) Database::value($sql, $params) === 0;
    }

    /**
     * @param string $value Значение.
     * @param string $arg   "таблица,столбец".
     * @return bool Запись с таким значением существует.
     */
    private function exists(string $value, string $arg): bool
    {
        [$table, $column] = explode(',', $arg);
        return (int) Database::value("SELECT COUNT(*) FROM $table WHERE $column = ?", [$value]) > 0;
    }
}
