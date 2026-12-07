<?php

declare(strict_types=1);

namespace Lying\VoMapper\Plan;

/**
 * Runtime execution plan for a single property.
 * Naming conversion, type resolution and similar costs are paid at collection time; runtime only
 * consumes this object read-only.
 *
 * nullable / hasDefault are packed into bit flags to reduce property reads at runtime.
 */
class PropertyPlan
{
    /** The property allows null. */
    public const FLAG_NULLABLE = 1;

    /** The property declares a default value. */
    public const FLAG_HAS_DEFAULT = 2;

    /** Lazy-loaded cache of the nested class execution plan; bound on the first recursive use at runtime. */
    public ?ClassPlan $nestedPlan = null;

    /**
     * @param string $name PHP property name
     * @param string $sourceKey Source data key read by from()
     * @param string $outputKey Output array key written by to()
     * @param PropertyKind $kind Mapping kind that selects the runtime branch
     * @param int $flags Combination of FLAG_* bits (nullable / hasDefault)
     * @param list<ScalarType> $unionTypes Native scalars allowed by ScalarUnion
     * @param null|ScalarType $fallbackType Fallback cast target for ScalarUnion
     * @param null|class-string $nestedClass Element class for NestedVo / VoList
     */
    public function __construct(
        public string $name,
        public string $sourceKey,
        public string $outputKey,
        public PropertyKind $kind,
        public int $flags,
        public array $unionTypes,
        public ?ScalarType $fallbackType,
        public ?string $nestedClass,
    ) {
    }
}
