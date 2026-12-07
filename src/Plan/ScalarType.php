<?php

declare(strict_types=1);

namespace Lying\VoMapper\Plan;

use RuntimeException;

/**
 * Scalar types supported by the mapper.
 *
 * Integer constants keep runtime union checks and fallback casts free of enum instance comparisons.
 * Single-scalar properties are compiled to a concrete PropertyKind and cast natively; cast() serves
 * only as the fallback for union types.
 */
class ScalarType
{
    public const Int = 1;

    public const Float = 2;

    public const String = 3;

    public const Bool = 4;

    /**
     * Map a PHP scalar type name to its ScalarType constant.
     */
    public static function tryFrom(string $typeName): ?int
    {
        return match ($typeName) {
            'int' => self::Int,
            'float' => self::Float,
            'string' => self::String,
            'bool' => self::Bool,
            default => null,
        };
    }

    /**
     * Map to the PropertyKind of a single-scalar property so runtime can cast natively.
     */
    public static function kind(int $type): int
    {
        return match ($type) {
            self::Int => PropertyKind::ScalarInt,
            self::Float => PropertyKind::ScalarFloat,
            self::String => PropertyKind::ScalarString,
            self::Bool => PropertyKind::ScalarBool,
            default => throw new RuntimeException(sprintf('Unknown scalar type: %d', $type)),
        };
    }

    /**
     * Cast a value to the target scalar type following PHP's implicit conversion rules.
     * No validation is performed: for example, casting "abc" to int yields 0.
     * Used only as the fallback for scalar union types.
     */
    public static function cast(int $type, mixed $value): bool|float|int|string
    {
        return match ($type) {
            self::Int => (int) $value,
            self::Float => (float) $value,
            self::String => (string) $value,
            self::Bool => (bool) $value,
            default => throw new RuntimeException(sprintf('Unknown scalar type: %d', $type)),
        };
    }

    /**
     * Detect the native scalar type of the value itself; returns null for non-scalars.
     */
    public static function of(mixed $value): ?int
    {
        return match (true) {
            is_bool($value) => self::Bool,
            is_int($value) => self::Int,
            is_float($value) => self::Float,
            is_string($value) => self::String,
            default => null,
        };
    }
}
