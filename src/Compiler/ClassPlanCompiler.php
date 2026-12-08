<?php

declare(strict_types=1);

namespace Lying\VoMapper\Compiler;

use Lying\VoMapper\Plan\ClassPlan;
use ReflectionClass;
use ReflectionProperty;

/**
 * Compiles an entire #[Vo] class into a runtime execution plan.
 *
 * Collection-time entry point: called by Vo::collectClass(), it performs reflection scanning and
 * per-property compilation. The result is stored in VoMapperCollector; runtime never touches reflection.
 */
class ClassPlanCompiler
{
    /**
     * @param int $namingStrategy NamingStrategy constant
     */
    public function __construct(private int $namingStrategy)
    {
    }

    public function compile(string $className): ClassPlan
    {
        $propertyCompiler = new PropertyPlanCompiler(
            new PropertyTypeResolver(),
            $this->namingStrategy,
        );

        $properties = [];
        $fromProperties = [];
        $hasReadonly = false;
        foreach ((new ReflectionClass($className))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            // Static properties have no per-instance state and are not mapped.
            if ($property->isStatic()) {
                continue;
            }
            $propertyPlan = $propertyCompiler->compile($className, $property);
            if ($propertyPlan !== null) {
                $properties[] = $propertyPlan;
                if ($property->isReadOnly()) {
                    // readonly properties cannot be written after construction, so from() skips them.
                    $hasReadonly = true;
                } else {
                    $fromProperties[] = $propertyPlan;
                }
            }
        }

        return new ClassPlan($className, $properties, $hasReadonly ? $fromProperties : null);
    }
}
