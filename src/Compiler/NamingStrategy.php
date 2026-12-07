<?php

declare(strict_types=1);

namespace Lying\VoMapper\Compiler;

use Hyperf\Stringable\Str;

/**
 * Naming strategy from property names to data keys.
 *
 * Derived from the two switches on #[Vo]; custom keys from #[VoName] are handled first by the caller.
 * snakeToCamel and camelToSnake are mutually exclusive; when both are enabled, only camelToSnake takes effect.
 */
enum NamingStrategy
{
    /** Keep property names unchanged. */
    case Identity;

    /** snake_case property name → lowerCamelCase data key. */
    case SnakeToCamel;

    /** lowerCamelCase property name → snake_case data key. */
    case CamelToSnake;

    /**
     * Normalize the switches on the #[Vo] annotation into a single strategy.
     */
    public static function fromFlags(bool $snakeToCamel, bool $camelToSnake): self
    {
        return match (true) {
            $camelToSnake => self::CamelToSnake,
            $snakeToCamel => self::SnakeToCamel,
            default => self::Identity,
        };
    }

    public function apply(string $propertyName): string
    {
        return match ($this) {
            self::CamelToSnake => Str::snake($propertyName),
            self::SnakeToCamel => Str::camel($propertyName),
            self::Identity => $propertyName,
        };
    }
}
