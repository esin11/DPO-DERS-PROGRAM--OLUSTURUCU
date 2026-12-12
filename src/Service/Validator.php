<?php
declare(strict_types=1);
namespace App\Service;

use InvalidArgumentException;

/** Form verisi için ortak denetimler. Hatalar kullanıcıya gösterilir. */
final class Validator
{
    public static function text(array $data, string $key, string $label, int $max = 100, bool $required = true): string
    {
        $value = trim(is_scalar($data[$key] ?? '') ? (string)($data[$key] ?? '') : '');
        if ($required && $value === '') {
            throw new InvalidArgumentException("{$label} boş olamaz.");
        }
        if (mb_strlen($value) > $max) {
            throw new InvalidArgumentException("{$label} en fazla {$max} karakter olabilir.");
        }
        return $value;
    }

    public static function int(array $data, string $key, string $label, int $min, int $max): int
    {
        $value = filter_var($data[$key] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        if ($value === false) {
            throw new InvalidArgumentException("{$label} {$min} ile {$max} arasında bir tam sayı olmalı.");
        }
        return $value;
    }

    public static function oneOf(array $data, string $key, string $label, array $allowed): string
    {
        $value = $data[$key] ?? $allowed[0];
        if (!in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("Geçersiz {$label}.");
        }
        return $value;
    }
}
