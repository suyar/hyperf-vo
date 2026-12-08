<?php

declare(strict_types=1);

namespace Lying\VoMapper;

use Lying\VoMapper\Plan\ClassPlan;
use Lying\VoMapper\Plan\PropertyKind;
use Lying\VoMapper\Plan\PropertyPlan;
use Lying\VoMapper\Plan\ScalarType;
use RuntimeException;

/**
 * Static entry point for converting Vo objects to and from arrays / JSON.
 *
 * Design notes:
 * - Reflection, type resolution and name conversion complete at collection time; runtime only consumes
 *   ClassPlan / PropertyPlan and never touches reflection.
 * - Lenient mapping: on from(), a missing field resolves as default → null (nullable) → skipped;
 *   unknown keys are ignored.
 * - Output policy: to() emits only initialized public properties; uninitialized properties are absent.
 * - Nesting is supported only between #[Vo]-annotated classes; DateTime / Enum / non-Vo objects are not handled.
 * - #[Vo] classes must be instantiable without arguments (no constructor, or all parameters have defaults).
 * - Use fromMany() / toMany() for batches; the plan is looked up once per batch.
 */
class VoMapper
{
    /**
     * Convert an array or JSON string to a Vo object.
     *
     * @template T of object
     *
     * @param array<string, mixed>|string $payload
     * @param class-string<T> $voClass
     *
     * @return T
     */
    public static function from(array|string $payload, string $voClass): object
    {
        if (is_string($payload)) {
            $payload = self::decodeJson($payload, $voClass);
        }

        return self::hydrate($payload, self::plan($voClass));
    }

    /**
     * Batch: rows of arrays / JSON strings → list of Vo objects.
     * The plan is resolved once at the start of the batch, eliminating per-row lookup and entry
     * overhead compared with calling from() in a loop.
     *
     * @template T of object
     *
     * @param array<int, array<string, mixed>|string> $rows
     * @param class-string<T> $voClass
     *
     * @return list<T>
     */
    public static function fromMany(array $rows, string $voClass): array
    {
        $plan = self::plan($voClass);
        $list = [];

        foreach ($rows as $row) {
            $list[] = self::hydrate(
                is_string($row) ? self::decodeJson($row, $voClass) : $row,
                $plan,
            );
        }

        return $list;
    }

    /**
     * Convert a Vo object to an associative array. The caller may json_encode the result.
     *
     * @return array<string, mixed>
     */
    public static function to(object $vo): array
    {
        return self::extract($vo, self::plan($vo::class));
    }

    /**
     * Batch: list of Vo objects → list of arrays.
     * Consecutive objects of the same class share one plan lookup; heterogeneous lists are supported.
     *
     * @param array<int, object> $vos
     *
     * @return list<array<string, mixed>>
     */
    public static function toMany(array $vos): array
    {
        $list = [];
        $cachedClass = null;
        $cachedPlan = null;

        foreach ($vos as $vo) {
            $class = $vo::class;
            if ($class !== $cachedClass) {
                $cachedClass = $class;
                $cachedPlan = self::plan($class);
            }
            $list[] = self::extract($vo, $cachedPlan);
        }

        return $list;
    }

    /**
     * @param class-string $voClass
     */
    private static function plan(string $voClass): ClassPlan
    {
        $plan = VoMapperCollector::getPlan($voClass);
        if ($plan === null) {
            throw new RuntimeException(sprintf('VoMapper: %s is not annotated by #[Vo]', $voClass));
        }

        return $plan;
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodeJson(string $json, string $voClass): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new RuntimeException(sprintf('VoMapper: invalid JSON for %s (%s)', $voClass, json_last_error_msg()));
        }

        return $decoded;
    }

    /**
     * Populate a Vo object from an array according to the execution plan.
     *
     * Hot path notes:
     * - `?? null` combines the existence check and value retrieval; a regular non-null value needs only one hash lookup.
     * - readonly properties are excluded from the from plan at collection time, so no per-property guard is needed.
     * - nullable / hasDefault are packed into flags, so the null branch reads the property only once.
     * - Single scalars are cast natively by kind, avoiding method calls.
     *
     * @param array<string, mixed> $payload
     */
    private static function hydrate(array $payload, ClassPlan $plan): object
    {
        $voClass = $plan->className;
        $vo = new $voClass();

        $nullableFlag = PropertyPlan::FLAG_NULLABLE;
        $defaultAndNullable = PropertyPlan::FLAG_HAS_DEFAULT | $nullableFlag;

        foreach ($plan->fromProperties ?? $plan->properties as $propertyPlan) {
            $name = $propertyPlan->name;
            $sourceKey = $propertyPlan->sourceKey;
            $value = $payload[$sourceKey] ?? null;

            if ($value === null) {
                $flags = $propertyPlan->flags;

                // Only the combination of hasDefault and nullable needs to distinguish an explicit null
                // from a missing key; for all other combinations both behave identically, so no
                // array_key_exists lookup is required.
                if (($flags & $defaultAndNullable) === $defaultAndNullable
                    && ! array_key_exists($sourceKey, $payload)) {
                    continue;
                }
                if ($flags & $nullableFlag) {
                    $vo->{$name} = null;
                }
                continue;
            }

            switch ($propertyPlan->kind) {
                case PropertyKind::ScalarInt:
                    if (! is_array($value) && ! is_object($value)) {
                        $vo->{$name} = (int) $value;
                    }
                    break;
                case PropertyKind::ScalarFloat:
                    if (! is_array($value) && ! is_object($value)) {
                        $vo->{$name} = (float) $value;
                    }
                    break;
                case PropertyKind::ScalarString:
                    if (! is_array($value) && ! is_object($value)) {
                        $vo->{$name} = (string) $value;
                    }
                    break;
                case PropertyKind::ScalarBool:
                    if (! is_array($value) && ! is_object($value)) {
                        $vo->{$name} = (bool) $value;
                    }
                    break;
                case PropertyKind::ScalarUnion:
                    if (! is_array($value) && ! is_object($value)) {
                        $nativeType = ScalarType::of($value);
                        $fallbackType = $propertyPlan->fallbackType;
                        $vo->{$name} = $nativeType !== null && in_array($nativeType, $propertyPlan->unionTypes, true)
                            ? $value
                            : ($fallbackType !== null ? ScalarType::cast($fallbackType, $value) : $value);
                    }
                    break;
                case PropertyKind::ArrayType:
                    if (is_array($value)) {
                        $vo->{$name} = $value;
                    }
                    break;
                case PropertyKind::Mixed:
                    $vo->{$name} = $value;
                    break;
                case PropertyKind::NestedVo:
                    if (is_array($value)) {
                        $vo->{$name} = self::hydrate($value, self::resolveNestedPlan($propertyPlan));
                    }
                    break;
                case PropertyKind::VoList:
                    if (! is_array($value) || ! array_is_list($value)) {
                        break;
                    }
                    $list = [];
                    $itemPlan = self::resolveNestedPlan($propertyPlan);
                    foreach ($value as $item) {
                        if (is_array($item)) {
                            $list[] = self::hydrate($item, $itemPlan);
                        }
                    }
                    $vo->{$name} = $list;
                    break;
            }
        }

        return $vo;
    }

    /**
     * Export a Vo object to an associative array according to the execution plan.
     *
     * Hot path notes:
     * - `?? null` combines the existence check and value retrieval; a regular non-null value needs only one hash lookup.
     * - outputKey is read once per property; every branch writes to the result array at a single point.
     */
    private static function extract(object $vo, ClassPlan $plan): array
    {
        // get_object_vars only returns initialized public properties; uninitialized typed properties are absent.
        // Policy: uninitialized properties do not appear in the output, while properties explicitly set to null
        // are emitted as null.
        $vars = get_object_vars($vo);
        $result = [];

        foreach ($plan->properties as $propertyPlan) {
            $name = $propertyPlan->name;
            $value = $vars[$name] ?? null;

            if ($value === null) {
                if (array_key_exists($name, $vars)) {
                    $result[$propertyPlan->outputKey] = null;
                }
                continue;
            }

            $outputKey = $propertyPlan->outputKey;

            switch ($propertyPlan->kind) {
                case PropertyKind::NestedVo:
                    $result[$outputKey] = is_object($value)
                        ? self::extract($value, self::resolvePlanForObject($value, $propertyPlan->nestedPlan))
                        : $value;
                    break;
                case PropertyKind::VoList:
                    if (! is_array($value)) {
                        $result[$outputKey] = $value;
                        break;
                    }
                    $itemPlan = self::resolveNestedPlan($propertyPlan);
                    $list = [];
                    foreach ($value as $item) {
                        $list[] = is_object($item)
                            ? self::extract($item, self::resolvePlanForObject($item, $itemPlan))
                            : $item;
                    }
                    $result[$outputKey] = $list;
                    break;
                default:
                    $result[$outputKey] = $value;
                    break;
            }
        }

        return $result;
    }

    /**
     * Get the nested class execution plan for a property, lazily loading and caching it on first use.
     */
    private static function resolveNestedPlan(PropertyPlan $propertyPlan): ClassPlan
    {
        if ($propertyPlan->nestedPlan !== null) {
            return $propertyPlan->nestedPlan;
        }

        if ($propertyPlan->nestedClass === null) {
            throw new RuntimeException(sprintf('VoMapper: property "%s" has no nested Vo class', $propertyPlan->name));
        }

        return $propertyPlan->nestedPlan = self::plan($propertyPlan->nestedClass);
    }

    /**
     * Get the execution plan for an object value: reuse the known plan when possible, otherwise look
     * it up by the actual class name (supports subclasses).
     */
    private static function resolvePlanForObject(object $value, ?ClassPlan $preferredPlan = null): ClassPlan
    {
        if ($preferredPlan !== null && $value::class === $preferredPlan->className) {
            return $preferredPlan;
        }

        return self::plan($value::class);
    }
}
