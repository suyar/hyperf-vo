<?php

declare(strict_types=1);

namespace Lying\VoMapper\Plan;

/**
 * Scalar types supported by the mapper.
 *
 * Used at collection time for type resolution and union convergence. At runtime, single-scalar
 * properties map through kind() to a concrete PropertyKind and are handled by native casts;
 * cast() serves only as the fallback for union types (a low-frequency path).
 */
enum ScalarType: string
{
    case Int = 'int';
    case Float = 'float';
    case String = 'string';
    case Bool = 'bool';

    /**
     * Map to the PropertyKind of a single-scalar property so runtime can cast natively.
     */
    public function kind(): PropertyKind
    {
        return match ($this) {
            self::Int => PropertyKind::ScalarInt,
            self::Float => PropertyKind::ScalarFloat,
            self::String => PropertyKind::ScalarString,
            self::Bool => PropertyKind::ScalarBool,
        };
    }

    /**
     * Cast a value to the target scalar type following PHP's implicit conversion rules.
     * No validation is performed: for example, casting "abc" to int yields 0.
     * Used only as the fallback for scalar union types.
     */
    public function cast(mixed $value): bool|float|int|string
    {
        return match ($this) {
            self::Int => (int) $value,
            self::Float => (float) $value,
            self::String => (string) $value,
            self::Bool => (bool) $value,
        };
    }

    /**
     * Detect the native scalar type of the value itself; returns null for non-scalars.
     */
    public static function of(mixed $value): ?self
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
