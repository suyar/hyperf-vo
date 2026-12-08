<?php

declare(strict_types=1);

namespace Lying\VoMapper\Plan;

/**
 * Runtime execution plan for a single Vo class.
 * Built once during annotation collection and consumed read-only by VoMapper at runtime.
 */
class ClassPlan
{
    /**
     * @param class-string $className
     * @param list<PropertyPlan> $properties Public properties participating in mapping, in to() output order
     * @param null|list<PropertyPlan> $fromProperties Properties written by from(); null when identical to $properties
     */
    public function __construct(
        public string $className,
        public array $properties,
        public ?array $fromProperties = null,
    ) {
    }
}
