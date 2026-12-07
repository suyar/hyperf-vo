<?php

declare(strict_types=1);

namespace Lying\VoMapper;

use Hyperf\Di\MetadataCollector;
use Lying\VoMapper\Plan\ClassPlan;

/**
 * Storage container for execution plans of #[Vo] classes.
 *
 * Written by Vo::collectClass() during annotation collection and read-only for VoMapper at runtime.
 * Registered in annotations.scan.collectors through the component ConfigProvider and serialized /
 * deserialized together with Hyperf's scan cache.
 */
class VoMapperCollector extends MetadataCollector
{
    protected static array $container = [];

    /**
     * Get the execution plan for the given class; returns null when the class is not registered.
     *
     * @param class-string $className
     */
    public static function getPlan(string $className): ?ClassPlan
    {
        return static::$container[$className] ?? null;
    }
}
