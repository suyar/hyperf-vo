<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks;

use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Benchmarks\Fixtures\CamelVo;
use Lying\VoMapper\Benchmarks\Fixtures\ChildVo;
use Lying\VoMapper\Benchmarks\Fixtures\Deep\DeepLevel1Vo;
use Lying\VoMapper\Benchmarks\Fixtures\Deep\DeepLevel2Vo;
use Lying\VoMapper\Benchmarks\Fixtures\Deep\DeepLevel3Vo;
use Lying\VoMapper\Benchmarks\Fixtures\Deep\DeepLevel4Vo;
use Lying\VoMapper\Benchmarks\Fixtures\FlatVo;
use Lying\VoMapper\Benchmarks\Fixtures\InnerVo;
use Lying\VoMapper\Benchmarks\Fixtures\ListVo;
use Lying\VoMapper\Benchmarks\Fixtures\NamedVo;
use Lying\VoMapper\Benchmarks\Fixtures\NestedVo;
use Lying\VoMapper\Benchmarks\Fixtures\PartialVo;
use Lying\VoMapper\Benchmarks\Fixtures\ReadonlyVo;
use Lying\VoMapper\Benchmarks\Fixtures\SnakeVo;
use Lying\VoMapper\Benchmarks\Fixtures\UnionVo;
use Lying\VoMapper\Benchmarks\Fixtures\WideVo;
use Lying\VoMapper\VoMapper;
use Lying\VoMapper\VoMapperCollector;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use RuntimeException;

/**
 * Benchmark scenario registry: registers all measured scenarios grouped by lifecycle.
 *
 * - registerCollection(): collection-time compilation and scan cache
 * - registerFrom(): from() mapping paths (scalar / union / naming / nested / list / inheritance / JSON) and baselines
 * - registerTo(): to() output paths and baselines
 *
 * Each group method is reusable on its own, so other benchmark scripts can run only the scenarios they care about.
 */
class Scenarios
{
    /**
     * @return list<class-string>
     */
    public static function fixtureClasses(): array
    {
        return [
            FlatVo::class,
            CamelVo::class,
            SnakeVo::class,
            NamedVo::class,
            UnionVo::class,
            InnerVo::class,
            NestedVo::class,
            ListVo::class,
            ChildVo::class,
            PartialVo::class,
            ReadonlyVo::class,
            WideVo::class,
            DeepLevel1Vo::class,
            DeepLevel2Vo::class,
            DeepLevel3Vo::class,
            DeepLevel4Vo::class,
        ];
    }

    public static function collectAll(): void
    {
        foreach (self::fixtureClasses() as $className) {
            self::collect($className);
        }
    }

    public static function register(Bench $bench): void
    {
        self::registerCollection($bench);
        self::registerFrom($bench);
        self::registerTo($bench);
    }

    public static function registerCollection(Bench $bench): void
    {
        // Warm up once to exclude initial class loading and reflection cache costs; measure only the plan objects themselves.
        self::collectAll();
        VoMapperCollector::clear();
        gc_collect_cycles();
        $memoryBefore = memory_get_usage();
        self::collectAll();
        gc_collect_cycles();
        $planMemory = memory_get_usage() - $memoryBefore;

        $propertyCount = 0;
        foreach (self::fixtureClasses() as $className) {
            $propertyCount += count(VoMapperCollector::getPlan($className)->properties);
        }

        $group = '收集期与扫描缓存';
        $bench->metric($group, '计划类数量 / 属性总数', count(self::fixtureClasses()) . ' / ' . $propertyCount);
        $bench->metric($group, '计划容器序列化大小', number_format(strlen(VoMapperCollector::serialize())) . ' B');
        $bench->metric($group, '计划常驻内存', number_format($planMemory) . ' B');

        $bench->run($group, 'compile_flat', '编译 FlatVo（10 属性）', 20_000, fn () => self::collect(FlatVo::class));
        $bench->run($group, 'compile_camel', '编译 CamelVo（5 属性，camelToSnake）', 20_000, fn () => self::collect(CamelVo::class));
        $bench->run($group, 'compile_nested', '编译 NestedVo（4 属性，含嵌套）', 20_000, fn () => self::collect(NestedVo::class));
        $bench->run($group, 'compile_list', '编译 ListVo（VoList）', 20_000, fn () => self::collect(ListVo::class));
        $bench->run($group, 'compile_wide', '编译 WideVo（22 属性）', 20_000, fn () => self::collect(WideVo::class));
        $bench->run($group, 'compile_deep', '编译深层链条（4 层 VO）', 10_000, fn () => self::collectDeepChain());

        // Take a container snapshot after all compilations to measure scan-cache serialization / deserialization.
        $blob = VoMapperCollector::serialize();
        $bench->run($group, 'serialize', '计划容器 serialize', 5_000, fn () => VoMapperCollector::serialize());
        $bench->run($group, 'deserialize', '计划容器 deserialize', 5_000, fn () => VoMapperCollector::deserialize($blob));
    }

    public static function registerFrom(Bench $bench): void
    {
        $group = '运行期 from';
        $flat = self::flatPayload();
        $coerce = self::coercePayload();
        $json = json_encode($flat);
        $readonly = ['id' => 123, 'immutable' => 999];

        $bench->run($group, 'from_flat', 'from(array) FlatVo（10 属性）', 100_000, fn () => VoMapper::from($flat, FlatVo::class));
        $bench->run($group, 'from_coerce', 'from(array) FlatVo（标量字符串入参强转）', 100_000, fn () => VoMapper::from($coerce, FlatVo::class));
        $bench->run($group, 'from_json', 'from(JSON) FlatVo（含 json_decode）', 50_000, fn () => VoMapper::from($json, FlatVo::class));
        $bench->run($group, 'from_missing', 'from(array) 全部字段缺失（走默认值）', 100_000, fn () => VoMapper::from([], FlatVo::class));
        $bench->run($group, 'from_null', 'from(array) 显式 null（nullable / 非 nullable）', 100_000, fn () => VoMapper::from(self::nullPayload(), FlatVo::class));
        $bench->run($group, 'from_readonly', 'from(array) ReadonlyVo（readonly 跳过）', 100_000, fn () => VoMapper::from($readonly, ReadonlyVo::class));
        $bench->run($group, 'from_union_native', 'from(array) 联合类型保持原生类型', 100_000, fn () => VoMapper::from(self::unionNativePayload(), UnionVo::class));
        $bench->run($group, 'from_union_fallback', 'from(array) 联合类型兜底强转', 100_000, fn () => VoMapper::from(self::unionFallbackPayload(), UnionVo::class));
        $bench->run($group, 'from_camel', 'from(array) camelToSnake 命名', 100_000, fn () => VoMapper::from(self::camelPayload(), CamelVo::class));
        $bench->run($group, 'from_snake', 'from(array) snakeToCamel 命名', 100_000, fn () => VoMapper::from(self::snakePayload(), SnakeVo::class));
        $bench->run($group, 'from_named', 'from(array) VoName + VoIgnore', 100_000, fn () => VoMapper::from(self::namedPayload(), NamedVo::class));
        $bench->run($group, 'from_nested', 'from(array) NestedVo（1 嵌套 + 1 nullable 嵌套）', 50_000, fn () => VoMapper::from(self::nestedPayload(), NestedVo::class));
        $bench->run($group, 'from_list100', 'from(array) ListVo（100 个元素）', 5_000, fn () => VoMapper::from(self::listPayload(), ListVo::class));
        $bench->run($group, 'from_child', 'from(array) 继承 VO（父子属性合并）', 50_000, fn () => VoMapper::from(self::childPayload(), ChildVo::class));
        $bench->run($group, 'from_wide', 'from(array) WideVo（22 属性）', 50_000, fn () => VoMapper::from(self::widePayload(), WideVo::class));
        $bench->run($group, 'from_deep', 'from(array) 深嵌套（4 层 + 嵌套列表）', 20_000, fn () => VoMapper::from(self::deepPayload(), DeepLevel1Vo::class));

        // Batch entry comparison: one plan lookup in fromMany() vs calling from() in a loop.
        $flatRows100 = array_fill(0, 100, self::flatPayload());
        $bench->run($group, 'from_many100', 'fromMany() 100 条（批量入口）', 1_000, fn () => VoMapper::fromMany($flatRows100, FlatVo::class));
        $bench->run($group, 'from_loop100', '循环 from() × 100（批量对照）', 1_000, function () use ($flatRows100): array {
            $list = [];
            foreach ($flatRows100 as $row) {
                $list[] = VoMapper::from($row, FlatVo::class);
            }
            return $list;
        });

        // Baselines: handwritten mapping / naive implementation that rescans via reflection on every call.
        $bench->run($group, 'from_handwritten', 'from(array) FlatVo（手写基线）', 100_000, fn () => self::handwrittenFlatFrom($flat));
        $bench->run($group, 'from_reflection', 'from(array) FlatVo（每次反射朴素基线）', 20_000, fn () => self::reflectionFlatFrom($flat));
    }

    public static function registerTo(Bench $bench): void
    {
        $group = '运行期 to';
        $flatVo = VoMapper::from(self::flatPayload(), FlatVo::class);
        $unionVo = VoMapper::from(self::unionNativePayload(), UnionVo::class);
        $camelVo = VoMapper::from(self::camelPayload(), CamelVo::class);
        $namedVo = VoMapper::from(self::namedPayload(), NamedVo::class);
        $nestedVo = VoMapper::from(self::nestedPayload(), NestedVo::class);
        $listVo = VoMapper::from(self::listPayload(), ListVo::class);
        $childVo = VoMapper::from(self::childPayload(), ChildVo::class);
        $partialVo = new PartialVo();
        $readonlyVo = VoMapper::from(['id' => 123, 'immutable' => 999], ReadonlyVo::class);
        $wideVo = VoMapper::from(self::widePayload(), WideVo::class);
        $deepVo = VoMapper::from(self::deepPayload(), DeepLevel1Vo::class);

        $bench->run($group, 'to_flat', 'to() FlatVo（10 属性）', 100_000, fn () => VoMapper::to($flatVo));
        $bench->run($group, 'to_uninitialized', 'to() PartialVo（跳过未初始化属性）', 100_000, fn () => VoMapper::to($partialVo));
        $bench->run($group, 'to_readonly', 'to() ReadonlyVo（readonly 导出）', 100_000, fn () => VoMapper::to($readonlyVo));
        $bench->run($group, 'to_union', 'to() UnionVo（联合类型）', 100_000, fn () => VoMapper::to($unionVo));
        $bench->run($group, 'to_camel', 'to() camelToSnake 命名', 100_000, fn () => VoMapper::to($camelVo));
        $bench->run($group, 'to_named', 'to() VoName + VoIgnore', 100_000, fn () => VoMapper::to($namedVo));
        $bench->run($group, 'to_nested', 'to() NestedVo', 50_000, fn () => VoMapper::to($nestedVo));
        $bench->run($group, 'to_list100', 'to() ListVo（100 个元素）', 5_000, fn () => VoMapper::to($listVo));
        $bench->run($group, 'to_child', 'to() 继承 VO', 50_000, fn () => VoMapper::to($childVo));
        $bench->run($group, 'to_wide', 'to() WideVo（22 属性）', 50_000, fn () => VoMapper::to($wideVo));
        $bench->run($group, 'to_deep', 'to() 深嵌套（4 层 + 嵌套列表）', 20_000, fn () => VoMapper::to($deepVo));

        // Batch entry comparison: one plan lookup in toMany() vs calling to() in a loop.
        $flatVos100 = array_fill(0, 100, $flatVo);
        $bench->run($group, 'to_many100', 'toMany() 100 条（批量入口）', 1_000, fn () => VoMapper::toMany($flatVos100));
        $bench->run($group, 'to_loop100', '循环 to() × 100（批量对照）', 1_000, function () use ($flatVos100): array {
            $list = [];
            foreach ($flatVos100 as $vo) {
                $list[] = VoMapper::to($vo);
            }
            return $list;
        });
        $bench->run($group, 'to_json', 'toJson() FlatVo（含 json_encode）', 50_000, fn () => $flatVo->toJson());
        $bench->run($group, 'to_handwritten', 'to() FlatVo（手写基线）', 100_000, fn () => self::handwrittenFlatTo($flatVo));
    }

    // ------------------------------------------------------------------ Internal

    private static function collect(string $className): void
    {
        $attributes = (new ReflectionClass($className))->getAttributes(Vo::class);
        if ($attributes === []) {
            throw new RuntimeException(sprintf('%s is missing #[Vo]', $className));
        }
        $attributes[0]->newInstance()->collectClass($className);
    }

    private static function collectDeepChain(): void
    {
        self::collect(DeepLevel1Vo::class);
        self::collect(DeepLevel2Vo::class);
        self::collect(DeepLevel3Vo::class);
        self::collect(DeepLevel4Vo::class);
    }

    /**
     * @return array<string, mixed>
     */
    private static function flatPayload(): array
    {
        return [
            'id' => 123,
            'name' => 'order-001',
            'price' => 99.5,
            'active' => true,
            'remark' => null,
            'tags' => ['a', 'b', 'c'],
            'createdAt' => '2026-01-01 00:00:00',
            'updatedAt' => '2026-01-02 00:00:00',
            'status' => 2,
            'extra' => ['channel' => 'web'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function coercePayload(): array
    {
        $payload = self::flatPayload();
        $payload['id'] = '123';
        $payload['price'] = '99.5';
        $payload['active'] = '1';
        $payload['status'] = '2';

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private static function nullPayload(): array
    {
        return [
            'id' => null,      // Non-nullable: skipped, keeps the default value
            'remark' => null,  // Nullable: assigned null
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function unionNativePayload(): array
    {
        return [
            'idOrCode' => 'CODE-9',
            'score' => 3.14,
            'note' => 'native',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function unionFallbackPayload(): array
    {
        return [
            'idOrCode' => true,  // bool is not in int|string → fallback cast to int
            'score' => true,     // bool is not in int|float|null → fallback cast to int
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function camelPayload(): array
    {
        return [
            'order_id' => 1,
            'user_name' => 'alice',
            'total_amount' => '9.90',
            'status_code' => 2,
            'created_at' => '2026-01-01 00:00:00',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function snakePayload(): array
    {
        return [
            'userId' => 1,
            'userName' => 'alice',
            'createdAt' => '2026-01-01 00:00:00',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function namedPayload(): array
    {
        return [
            'custom_key' => 'v',
            'plain' => 'p',
            'secret' => 'should-be-ignored',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function nestedPayload(): array
    {
        return [
            'id' => 1,
            'name' => 'parent',
            'inner' => ['id' => 2, 'title' => 'child'],
            'maybeInner' => ['id' => 3, 'title' => 'maybe'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function listPayload(): array
    {
        $items = [];
        for ($i = 0; $i < 100; ++$i) {
            $items[] = ['id' => $i, 'title' => 'item-' . $i];
        }

        return ['title' => 'list', 'items' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    private static function childPayload(): array
    {
        return [
            'parentField' => 'p',
            'renamed_in_parent' => 3,
            'childField' => 'c',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function widePayload(): array
    {
        return [
            'id' => 1,
            'order_no' => 'NO-1',
            'amount' => 99.5,
            'paid' => true,
            'remark' => null,
            'user_id' => 7,
            'tags' => ['a', 'b'],
            'extra' => ['k' => 'v'],
            'channel' => 'web',
            'score' => 3.5,
            'display_name' => 'Alice',
            'owner' => ['id' => 2, 'title' => 'owner'],
            'items' => [
                ['id' => 3, 'title' => 'i1'],
                ['id' => 4, 'title' => 'i2'],
            ],
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-02 00:00:00',
            'deleted_at' => null,
            'status' => 1,
            'version' => 2,
            'discount' => 0.5,
            'refunded' => false,
            'currency' => 'USD',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function deepPayload(): array
    {
        return [
            'title' => 'root',
            'branch' => [
                'code' => 'b1',
                'node' => [
                    'label' => 'n1',
                    'leaf' => ['id' => 1, 'name' => 'l1', 'meta' => ['x' => 1]],
                    'maybeLeaf' => null,
                    'leaves' => [
                        ['id' => 11, 'name' => 'leaf-a', 'meta' => []],
                    ],
                ],
                'maybeNode' => [
                    'label' => 'n2',
                    'leaf' => ['id' => 2, 'name' => 'l2', 'meta' => []],
                    'maybeLeaf' => null,
                    'leaves' => [],
                ],
            ],
            'branches' => [
                [
                    'code' => 'b2',
                    'node' => [
                        'label' => 'n3',
                        'leaf' => ['id' => 3, 'name' => 'l3', 'meta' => []],
                        'maybeLeaf' => null,
                        'leaves' => [],
                    ],
                    'maybeNode' => null,
                ],
            ],
        ];
    }

    // -------------------------------------------------------------- Baselines

    /**
     * @param array<string, mixed> $payload
     */
    private static function handwrittenFlatFrom(array $payload): FlatVo
    {
        $vo = new FlatVo();
        $vo->id = (int) $payload['id'];
        $vo->name = (string) $payload['name'];
        $vo->price = (float) $payload['price'];
        $vo->active = (bool) $payload['active'];
        $vo->remark = $payload['remark'] ?? null;
        $vo->tags = $payload['tags'];
        $vo->createdAt = (string) $payload['createdAt'];
        $vo->updatedAt = (string) $payload['updatedAt'];
        $vo->status = (int) $payload['status'];
        $vo->extra = $payload['extra'];

        return $vo;
    }

    private static function handwrittenFlatTo(FlatVo $vo): array
    {
        return [
            'id' => $vo->id,
            'name' => $vo->name,
            'price' => $vo->price,
            'active' => $vo->active,
            'remark' => $vo->remark,
            'tags' => $vo->tags,
            'createdAt' => $vo->createdAt,
            'updatedAt' => $vo->updatedAt,
            'status' => $vo->status,
            'extra' => $vo->extra,
        ];
    }

    /**
     * Naive implementation that rescans via reflection on every call, used as the comparison baseline.
     *
     * @param array<string, mixed> $payload
     */
    private static function reflectionFlatFrom(array $payload): FlatVo
    {
        $vo = new FlatVo();
        foreach ((new ReflectionClass($vo))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();
            if (! array_key_exists($name, $payload)) {
                continue;
            }

            $value = $payload[$name];
            $type = $property->getType();
            if ($type instanceof ReflectionNamedType && $type->isBuiltin()) {
                $value = match ($type->getName()) {
                    'int' => (int) $value,
                    'float' => (float) $value,
                    'string' => (string) $value,
                    'bool' => (bool) $value,
                    default => $value,
                };
            }
            $vo->{$name} = $value;
        }

        return $vo;
    }
}
