<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeInterface;
use Nette\Utils\Strings;
use Stringable;
use UnexpectedValueException;

/** Typed values from loose input (form, import, database row); blank text becomes null. */
final class Convert
{
    public static function toInt(mixed $value): int
    {
        if (!is_numeric($value)) {
            throw self::unexpected('an integer', $value);
        }

        return (int) $value;
    }

    public static function toIntOrNull(mixed $value): ?int
    {
        return $value === null ? null : self::toInt($value);
    }

    public static function toString(mixed $value): string
    {
        if (!is_scalar($value) && !$value instanceof Stringable) {
            throw self::unexpected('a string', $value);
        }

        return (string) $value;
    }

    public static function toDateTime(mixed $value): DateTimeInterface
    {
        if (!$value instanceof DateTimeInterface) {
            throw self::unexpected('a date', $value);
        }

        return $value;
    }

    public static function toText(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $text = Strings::trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : $text;
    }

    public static function toMultilineText(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $text = Strings::trim(Strings::normalize((string) $value));

        return $text === '' ? null : $text;
    }

    private static function unexpected(string $expected, mixed $value): UnexpectedValueException
    {
        $type = get_debug_type($value);

        return new UnexpectedValueException("Expected {$expected}, got {$type}.");
    }
}
