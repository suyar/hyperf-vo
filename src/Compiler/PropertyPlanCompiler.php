<?php

declare(strict_types=1);

namespace Lying\VoMapper\Compiler;

use Lying\VoMapper\Annotation\VoIgnore;
use Lying\VoMapper\Annotation\VoList;
use Lying\VoMapper\Annotation\VoName;
use Lying\VoMapper\Plan\PropertyKind;
use Lying\VoMapper\Plan\PropertyPlan;
use Lying\VoMapper\Plan\ScalarType;
use ReflectionProperty;
use RuntimeException;

/**
 * Compiles a single property into a runtime PropertyPlan.
 *
 * Combines #[VoIgnore] / #[VoName] / #[VoList] with the PHP type declaration:
 * - #[VoIgnore]: returns null, skipping the property
 * - #[VoList]: the property must be able to hold an array (array / ?array / mixed / untyped)
 * - otherwise: derives the mapping kind from the PHP type and applies the naming strategy
 */
class PropertyPlanCompiler
{
    /** Fallback cast priority for union types: int → float → string → bool. */
    private const FALLBACK_PRIORITY = [ScalarType::Int, ScalarType::Float, ScalarType::String, ScalarType::Bool];

    public function __construct(
        private PropertyTypeResolver $typeResolver,
        private NamingStrategy $namingStrategy,
    ) {
    }

    public function compile(string $className, ReflectionProperty $property): ?PropertyPlan
    {
        $voName = null;
        $listClass = null;

        foreach ($property->getAttributes() as $attributeReflection) {
            $attribute = $attributeReflection->newInstance();
            if ($attribute instanceof VoIgnore) {
                return null;
            }
            if ($attribute instanceof VoName) {
                $voName = $attribute->name;
            } elseif ($attribute instanceof VoList) {
                $listClass = $attribute->class;
            }
        }

        $resolved = $this->typeResolver->resolve($className, $property);

        if ($listClass !== null) {
            // Reuse the resolved type to validate the declared shape and reject incompatible forms
            // such as iterable / object / unions.
            if ($resolved->kind !== PropertyKind::ArrayType && $resolved->kind !== PropertyKind::Mixed) {
                throw new RuntimeException(sprintf('VoMapper: %s::$%s with #[VoList] must be declared as array, ?array, mixed or untyped', $className, $property->name));
            }
            $kind = PropertyKind::VoList;
            $nestedClass = $listClass;
            $scalarTypes = [];
        } else {
            $kind = $resolved->kind;
            $nestedClass = $resolved->nestedClass;
            $scalarTypes = $resolved->scalarTypes;
        }

        // #[VoName] takes precedence over the naming strategy.
        $key = $voName !== null && $voName !== ''
            ? $voName
            : $this->namingStrategy->apply($property->name);

        return new PropertyPlan(
            name: $property->name,
            sourceKey: $key,
            outputKey: $key,
            kind: $kind,
            flags: ($resolved->nullable ? PropertyPlan::FLAG_NULLABLE : 0)
                | ($property->hasDefaultValue() ? PropertyPlan::FLAG_HAS_DEFAULT : 0),
            unionTypes: $kind === PropertyKind::ScalarUnion ? $scalarTypes : [],
            fallbackType: $kind === PropertyKind::ScalarUnion ? $this->fallbackType($scalarTypes) : null,
            nestedClass: $nestedClass,
        );
    }

    /**
     * @param list<ScalarType> $scalarTypes
     */
    private function fallbackType(array $scalarTypes): ?ScalarType
    {
        foreach (self::FALLBACK_PRIORITY as $type) {
            if (in_array($type, $scalarTypes, true)) {
                return $type;
            }
        }

        return null;
    }
}
