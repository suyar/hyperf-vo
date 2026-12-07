<?php

declare(strict_types=1);

namespace Lying\VoMapper\Compiler;

use Hyperf\Stringable\Str;
use RuntimeException;

/**
 * Naming strategy from property names to data keys.
 *
 * Integer constants are used at collection time only; runtime reads the generated keys from the plan.
 * Custom keys from #[VoName] are handled first by the caller. snakeToCamel and camelToSnake are
 * mutually exclusive; when both are enabled, only camelToSnake takes effect.
 */
class NamingStrategy
{
    /** Keep property names unchanged. */
    public const Identity = 0;

    /** snake_case property name → lowerCamelCase data key. */
    public const SnakeToCamel = 1;

    /** lowerCamelCase property name → snake_case data key. */
    public const CamelToSnake = 2;

    /**
     * Normalize the switches on the #[Vo] annotation into a single strategy.
     */
    public static function fromFlags(bool $snakeToCamel, bool $camelToSnake): int
    {
        return match (true) {
            $camelToSnake => self::CamelToSnake,
            $snakeToCamel => self::SnakeToCamel,
            default => self::Identity,
        };
    }

    public static function apply(int $strategy, string $propertyName): string
    {
        return match ($strategy) {
            self::CamelToSnake => Str::snake($propertyName),
            self::SnakeToCamel => Str::camel($propertyName),
            self::Identity => $propertyName,
            default => throw new RuntimeException(sprintf('Unknown naming strategy: %d', $strategy)),
        };
    }
}
