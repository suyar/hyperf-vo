<?php

declare(strict_types=1);

namespace Lying\VoMapper\Compiler;

use Lying\VoMapper\Plan\PropertyKind;
use Lying\VoMapper\Plan\ScalarType;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionUnionType;
use RuntimeException;

/**
 * Resolves PHP type declarations of properties.
 *
 * Called only at collection time; produces the intermediate type description needed to assemble
 * an execution plan:
 * - scalars and their nullable / union forms
 * - native array, mixed / untyped
 * - non-builtin types are treated as nested Vo
 * Unsupported types (iterable / object / callable, object unions, IntersectionType, etc.) throw an exception.
 */
class PropertyTypeResolver
{
    public function resolve(string $className, ReflectionProperty $property): ResolvedPropertyType
    {
        $type = $property->getType();

        // Untyped declaration: treat as mixed and pass through.
        if ($type === null) {
            return new ResolvedPropertyType(PropertyKind::Mixed, true, [], null);
        }

        if ($type instanceof ReflectionIntersectionType) {
            throw new RuntimeException(sprintf('VoMapper: %s::$%s IntersectionType is not supported', $className, $property->name));
        }

        if ($type instanceof ReflectionUnionType) {
            return $this->resolveUnion($className, $property, $type);
        }

        if (! $type instanceof ReflectionNamedType) {
            throw new RuntimeException(sprintf('VoMapper: %s::$%s type is not supported', $className, $property->name));
        }

        return $this->resolveNamed($className, $property, $type);
    }

    private function resolveNamed(string $className, ReflectionProperty $property, ReflectionNamedType $type): ResolvedPropertyType
    {
        $typeName = $type->getName();
        $nullable = $type->allowsNull();

        if (! $type->isBuiltin()) {
            if ($typeName === 'self' || $typeName === 'parent') {
                // PHP 8.5+ already resolves these in reflection; normalize older runtimes to the same concrete class name.
                $declaringClass = $property->getDeclaringClass();
                if ($typeName === 'self') {
                    $typeName = $declaringClass->getName();
                } else {
                    $parentClass = $declaringClass->getParentClass();
                    if ($parentClass !== false) {
                        $typeName = $parentClass->getName();
                    }
                }
            }
            // Non-builtin types are treated as nested Vo; the target class plan is bound lazily during runtime recursion.
            return new ResolvedPropertyType(PropertyKind::NestedVo, $nullable, [], $typeName);
        }

        if ($typeName === 'mixed') {
            return new ResolvedPropertyType(PropertyKind::Mixed, true, [], null);
        }

        if ($typeName === 'array') {
            return new ResolvedPropertyType(PropertyKind::ArrayType, $nullable, [], null);
        }

        $scalarType = ScalarType::tryFrom($typeName);
        if ($scalarType !== null) {
            // Split a single scalar by target type into ScalarInt / ScalarFloat / ScalarString / ScalarBool.
            return new ResolvedPropertyType(ScalarType::kind($scalarType), $nullable, [$scalarType], null);
        }

        // Other builtin types (iterable / object / callable / true / false, etc.) are not supported.
        throw new RuntimeException(sprintf('VoMapper: %s::$%s type "%s" is not supported', $className, $property->name, $typeName));
    }

    private function resolveUnion(string $className, ReflectionProperty $property, ReflectionUnionType $union): ResolvedPropertyType
    {
        $nullable = false;
        $scalarTypes = [];

        foreach ($union->getTypes() as $member) {
            // DNF types (PHP 8.2) expose intersections as union members; reject them like standalone intersections.
            if ($member instanceof ReflectionIntersectionType) {
                throw new RuntimeException(sprintf('VoMapper: %s::$%s IntersectionType is not supported', $className, $property->name));
            }

            if (! $member instanceof ReflectionNamedType) {
                throw new RuntimeException(sprintf('VoMapper: %s::$%s union member must be a named type', $className, $property->name));
            }

            $memberName = $member->getName();

            if ($memberName === 'null') {
                $nullable = true;
                continue;
            }

            // Only builtin scalar types are allowed; object unions and object+scalar unions are rejected.
            $scalarType = $member->isBuiltin() ? ScalarType::tryFrom($memberName) : null;
            if ($scalarType === null) {
                throw new RuntimeException(sprintf('VoMapper: %s::$%s union only supports scalar types (int|float|string|bool) plus null, got "%s"', $className, $property->name, $memberName));
            }

            $scalarTypes[] = $scalarType;
        }

        if ($scalarTypes === []) {
            throw new RuntimeException(sprintf('VoMapper: %s::$%s union must contain at least one scalar type', $className, $property->name));
        }

        // A single scalar + null degrades to the concrete scalar type and is cast natively at runtime.
        if (count($scalarTypes) === 1) {
            return new ResolvedPropertyType(ScalarType::kind($scalarTypes[0]), $nullable, $scalarTypes, null);
        }

        return new ResolvedPropertyType(PropertyKind::ScalarUnion, $nullable, $scalarTypes, null);
    }
}
