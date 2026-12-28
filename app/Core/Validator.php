<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

final class Validator
{
    public const MAX_AMOUNT = 999_999_999_999;

    /** @var array<string, string> */
    private array $errors = [];

    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function failIfErrors(string $message = 'Data tidak valid'): void
    {
        if ($this->hasErrors()) {
            throw new HttpException(422, 'VALIDATION_ERROR', $message, $this->errors);
        }
    }

    public function requiredString(mixed $value, string $field, string $label, int $min = 1, int $max = 255): string
    {
        $str = is_string($value) ? trim($value) : '';
        $len = mb_strlen($str);
        if ($len < $min) {
            $this->addError($field, "{$label} wajib diisi.");
        } elseif ($len > $max) {
            $this->addError($field, "{$label} maksimal {$max} karakter.");
        }
        return $str;
    }

    public function optionalString(mixed $value, string $field, string $label, int $max = 255): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = is_string($value) ? trim($value) : '';
        if ($str === '') {
            return null;
        }
        if (mb_strlen($str) > $max) {
            $this->addError($field, "{$label} maksimal {$max} karakter.");
        }
        return $str;
    }

    public function email(mixed $value, string $field = 'email'): string
    {
        $str = is_string($value) ? strtolower(trim($value)) : '';
        if ($str === '' || filter_var($str, FILTER_VALIDATE_EMAIL) === false || mb_strlen($str) > 190) {
            $this->addError($field, 'Format email tidak valid.');
        }
        return $str;
    }

    public function positiveInt(mixed $value, string $field, string $label, int $min = 1, int $max = self::MAX_AMOUNT): int
    {
        if (is_string($value)) {
            $clean = trim($value);
            if ($clean === '' || !preg_match('/^\d+$/', $clean)) {
                $this->addError($field, "{$label} harus berupa bilangan bulat positif.");
                return 0;
            }
            $num = (int) $clean;
        } elseif (is_int($value)) {
            $num = $value;
        } else {
            $this->addError($field, "{$label} wajib berupa angka bulat.");
            return 0;
        }

        if ($num < $min) {
            $this->addError($field, "{$label} wajib lebih dari " . ($min - 1) . '.');
        } elseif ($num > $max) {
            $this->addError($field, "{$label} melebihi batas maksimum.");
        }
        return $num;
    }

    public function signedInt(mixed $value, string $field, string $label, int $min = -999_999_999_999, int $max = self::MAX_AMOUNT): int
    {
        if (is_string($value)) {
            $clean = trim($value);
            if ($clean === '' || !preg_match('/^-?\d+$/', $clean)) {
                $this->addError($field, "{$label} harus berupa bilangan bulat.");
                return 0;
            }
            $num = (int) $clean;
        } elseif (is_int($value)) {
            $num = $value;
        } else {
            $this->addError($field, "{$label} harus berupa bilangan bulat.");
            return 0;
        }

        if ($num < $min || $num > $max) {
            $this->addError($field, "{$label} di luar rentang yang diizinkan.");
        }
        return $num;
    }

    /**
     * @param list<string> $allowed
     */
    public function enum(mixed $value, array $allowed, string $field, string $label): string
    {
        $str = is_string($value) ? trim($value) : '';
        if (!in_array($str, $allowed, true)) {
            $this->addError($field, "{$label} tidak valid.");
        }
        return $str;
    }

    public function date(mixed $value, string $field, string $label): string
    {
        $str = is_string($value) ? trim($value) : '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            $this->addError($field, "{$label} harus berformat YYYY-MM-DD.");
            return '';
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $str);
        if (!$dt || $dt->format('Y-m-d') !== $str) {
            $this->addError($field, "{$label} bukan tanggal yang valid.");
            return '';
        }
        return $str;
    }

    public function month(mixed $value, string $field, string $label): string
    {
        $str = is_string($value) ? trim($value) : '';
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $str)) {
            $this->addError($field, "{$label} harus berformat YYYY-MM.");
            return '';
        }
        return $str;
    }
}
