<?php

declare(strict_types=1);

namespace App\Utils\Traits;

use InvalidArgumentException;

trait HasEnumHelpers
{
    public function is(string|self $value): bool
    {
        if ($value instanceof self) {
            $value = $value->value;
        }

        return $this->value === $value;
    }

    public function isNot(string|self $value): bool
    {
        return ! $this->is($value);
    }

    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public static function keys(): array
    {
        return array_map(fn (self $c) => $c->name, self::cases());
    }

    public static function asKeyValueArray(): array
    {
        return array_combine(self::keys(), self::values());
    }

    public static function fromKey(string $key): self
    {
        return self::fromKeyOrValue($key, true);
    }

    public static function fromKeyOrValue(mixed $value, bool $key = false): self
    {
        foreach (self::cases() as $case) {
            if ($key ? $case->name === $value : $case->value === $value) {
                return $case;
            }
        }

        throw new InvalidArgumentException("No enum case found for value: {$value}");
    }

    public static function asArray(): array
    {
        return array_map(fn (self $value) => $value->value, self::cases());
    }

    public static function fromValue(string $value): self
    {
        return self::from($value);
    }

    public static function asSeparatedString(string $separator = ','): string
    {
        return implode($separator, array_map(fn (self $value) => $value->value, self::cases()));
    }
}
