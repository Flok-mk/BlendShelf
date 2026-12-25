<?php

declare(strict_types=1);

namespace BlendShelf\Service;

use DomainException;

final class UserInput
{
    public static function text(array $data, string $field): string
    {
        return is_string($data[$field] ?? null) ? trim($data[$field]) : '';
    }

    public static function id(mixed $value): ?int
    {
        return is_int($value) && $value > 0 || is_string($value) && preg_match('/^[1-9][0-9]{0,8}$/D', $value)
            ? (int) $value : null;
    }

    public static function requireText(array $data, string $field, string $label, int $max, int $min = 1): string
    {
        $value = self::text($data, $field);
        $length = mb_strlen($value, 'UTF-8');
        if ($length < $min || $length > $max) {
            throw new DomainException($min === 0 ? "{$label}. Допустимо до {$max} символов."
                : "{$label}. Укажи от {$min} до {$max} символов.");
        }

        return $value;
    }
}
