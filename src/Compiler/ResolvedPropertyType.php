<?php

declare(strict_types=1);

namespace Lying\VoMapper\Compiler;

use Lying\VoMapper\Plan\PropertyKind;
use Lying\VoMapper\Plan\ScalarType;

/**
 * Collection-time intermediate result of property type resolution.
 * Carries the output of PropertyTypeResolver and feeds PropertyPlanCompiler, which assembles the execution plan.
 */
class ResolvedPropertyType
{
    /**
     * @param list<ScalarType> $scalarTypes Set of scalar types (populated for single scalars and ScalarUnion)
     * @param null|class-string $nestedClass Nested Vo class (populated for NestedVo)
     */
    public function __construct(
        public PropertyKind $kind,
        public bool $nullable,
        public array $scalarTypes,
        public ?string $nestedClass,
    ) {
    }
}
