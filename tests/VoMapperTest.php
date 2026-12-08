<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests;

use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\ConfigProvider;
use Lying\VoMapper\Tests\Fixtures\Bad\DnfTypeVo;
use Lying\VoMapper\Tests\Fixtures\Bad\IntersectionVo;
use Lying\VoMapper\Tests\Fixtures\Bad\NonVoNestedVo;
use Lying\VoMapper\Tests\Fixtures\Bad\ObjectUnionVo;
use Lying\VoMapper\Tests\Fixtures\Bad\ParentTypeVo;
use Lying\VoMapper\Tests\Fixtures\Bad\UnsupportedTypeVo;
use Lying\VoMapper\Tests\Fixtures\Bad\VoListWrongTypeVo;
use Lying\VoMapper\Tests\Fixtures\BasicVo;
use Lying\VoMapper\Tests\Fixtures\BothNamingVo;
use Lying\VoMapper\Tests\Fixtures\CamelToSnakeVo;
use Lying\VoMapper\Tests\Fixtures\Deep\DeepLevel1Vo;
use Lying\VoMapper\Tests\Fixtures\Deep\DeepLevel2Vo;
use Lying\VoMapper\Tests\Fixtures\Deep\DeepLevel3Vo;
use Lying\VoMapper\Tests\Fixtures\Deep\DeepLevel4Vo;
use Lying\VoMapper\Tests\Fixtures\DefaultValueVo;
use Lying\VoMapper\Tests\Fixtures\EmptyNameVo;
use Lying\VoMapper\Tests\Fixtures\IgnoreVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\ChildParentVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\ChildVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\HasParentVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\InheritedReadonlyStaticVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\ParentRefVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\ParentVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\PlainParent;
use Lying\VoMapper\Tests\Fixtures\Inheritance\ReadonlyStaticParentVo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\UnannotatedChild;
use Lying\VoMapper\Tests\Fixtures\InnerVo;
use Lying\VoMapper\Tests\Fixtures\ListMixedTypeVo;
use Lying\VoMapper\Tests\Fixtures\ListVo;
use Lying\VoMapper\Tests\Fixtures\NamedVo;
use Lying\VoMapper\Tests\Fixtures\NestedVo;
use Lying\VoMapper\Tests\Fixtures\NullableVo;
use Lying\VoMapper\Tests\Fixtures\PromotedReadonlyVo;
use Lying\VoMapper\Tests\Fixtures\ReadonlyNestedVo;
use Lying\VoMapper\Tests\Fixtures\ReadonlyPropertyVo;
use Lying\VoMapper\Tests\Fixtures\SelfTypeVo;
use Lying\VoMapper\Tests\Fixtures\SnakeToCamelVo;
use Lying\VoMapper\Tests\Fixtures\StaticPropertyVo;
use Lying\VoMapper\Tests\Fixtures\UninitializedReadonlyVo;
use Lying\VoMapper\Tests\Fixtures\UnionScalarVo;
use Lying\VoMapper\Tests\Fixtures\WideVo;
use Lying\VoMapper\VoMapper;
use Lying\VoMapper\VoMapperCollector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;
use stdClass;

/**
 * @internal
 * @coversNothing
 */
class VoMapperTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        // Test fixtures are outside the application scan path, so collection must be triggered manually at test startup.
        $fixtures = [
            BasicVo::class,
            NullableVo::class,
            DefaultValueVo::class,
            IgnoreVo::class,
            NamedVo::class,
            SnakeToCamelVo::class,
            CamelToSnakeVo::class,
            BothNamingVo::class,
            UnionScalarVo::class,
            InnerVo::class,
            NestedVo::class,
            ListVo::class,
            ListMixedTypeVo::class,
            ChildVo::class,
            ParentVo::class,
            ParentRefVo::class,
            EmptyNameVo::class,
            HasParentVo::class,
            ChildParentVo::class,
            WideVo::class,
            StaticPropertyVo::class,
            ReadonlyPropertyVo::class,
            UninitializedReadonlyVo::class,
            PromotedReadonlyVo::class,
            ReadonlyNestedVo::class,
            ReadonlyStaticParentVo::class,
            InheritedReadonlyStaticVo::class,
            DeepLevel1Vo::class,
            DeepLevel2Vo::class,
            DeepLevel3Vo::class,
            DeepLevel4Vo::class,
        ];

        foreach ($fixtures as $class) {
            self::collect($class);
        }
    }

    public function testFromBasicScalarsCoercesValues(): void
    {
        $obj = VoMapper::from([
            'intVal' => '123',
            'floatVal' => '3.14',
            'stringVal' => 42,
            'boolVal' => 1,
            'arrayVal' => ['a', 'b'],
            'mixedVal' => ['anything' => true],
        ], BasicVo::class);

        $this->assertInstanceOf(BasicVo::class, $obj);
        $this->assertSame(123, $obj->intVal);
        $this->assertSame(3.14, $obj->floatVal);
        $this->assertSame('42', $obj->stringVal);
        $this->assertTrue($obj->boolVal);
        $this->assertSame(['a', 'b'], $obj->arrayVal);
        $this->assertSame(['anything' => true], $obj->mixedVal);
    }

    public function testToBasicScalarsRoundTrip(): void
    {
        $obj = new BasicVo();
        $obj->intVal = 1;
        $obj->floatVal = 2.5;
        $obj->stringVal = 'hello';
        $obj->boolVal = false;
        $obj->arrayVal = [1, 2];
        $obj->mixedVal = null;

        $arr = VoMapper::to($obj);

        $this->assertSame([
            'intVal' => 1,
            'floatVal' => 2.5,
            'stringVal' => 'hello',
            'boolVal' => false,
            'arrayVal' => [1, 2],
            'mixedVal' => null,
        ], $arr);
    }

    public function testFromAcceptsJsonString(): void
    {
        $obj = VoMapper::from('{"intVal":1,"floatVal":1.0,"stringVal":"x","boolVal":true,"arrayVal":[],"mixedVal":null}', BasicVo::class);
        $this->assertSame(1, $obj->intVal);
        $this->assertSame('x', $obj->stringVal);
        $this->assertTrue($obj->boolVal);
    }

    public function testFromInvalidJsonThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('VoMapper: invalid JSON');
        VoMapper::from('not-a-json', BasicVo::class);
    }

    public function testFromUnregisteredClassThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not annotated by #[Vo]');
        VoMapper::from([], stdClass::class);
    }

    public function testToUnregisteredClassThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not annotated by #[Vo]');
        VoMapper::to(new stdClass());
    }

    public function testFromMissingFieldKeepsDefault(): void
    {
        $obj = VoMapper::from([], DefaultValueVo::class);

        $this->assertSame(7, $obj->count);
        $this->assertSame('default', $obj->label);
        $this->assertNull($obj->optional);
    }

    public function testFromMissingNonNullableFieldRemainsUninitialized(): void
    {
        $obj = VoMapper::from([], DefaultValueVo::class);

        // Required field has no default and is not nullable; a missing source keeps it uninitialized, so it is absent from output.
        $arr = VoMapper::to($obj);
        $this->assertArrayNotHasKey('required', $arr);
        $this->assertSame([
            'count' => 7,
            'label' => 'default',
            'optional' => null,
        ], $arr);
    }

    public function testFromExtraFieldsIgnored(): void
    {
        $obj = VoMapper::from([
            'intVal' => 1,
            'floatVal' => 1.0,
            'stringVal' => 'a',
            'boolVal' => true,
            'arrayVal' => [],
            'mixedVal' => null,
            'unknownField' => 'should be ignored',
        ], BasicVo::class);

        $this->assertSame(1, $obj->intVal);
        $this->assertObjectNotHasProperty('unknownField', $obj);
    }

    public function testStaticPropertyIgnored(): void
    {
        $obj = StaticPropertyVo::from(['value' => 1, 'counter' => 99]);

        $this->assertSame(1, $obj->value);
        $this->assertSame(10, StaticPropertyVo::$counter);
        $this->assertSame(['value' => 1], $obj->to());
    }

    public function testReadonlyPropertySkippedByFromButExportedByTo(): void
    {
        $obj = ReadonlyPropertyVo::from(['value' => 1, 'immutable' => 99]);

        $this->assertSame(1, $obj->value);
        $this->assertSame(7, $obj->immutable);
        $this->assertSame(['value' => 1, 'immutable' => 7], $obj->to());
    }

    public function testUninitializedReadonlyPropertyOmittedFromTo(): void
    {
        $obj = UninitializedReadonlyVo::from(['value' => 1, 'immutable' => 99]);

        $this->assertSame(1, $obj->value);
        $this->assertSame(['value' => 1], $obj->to());
        $this->assertFalse((new ReflectionClass(UninitializedReadonlyVo::class))->getProperty('immutable')->isInitialized($obj));
    }

    public function testPromotedReadonlyPropertySkippedByFrom(): void
    {
        $obj = PromotedReadonlyVo::from(['id' => 99, 'name' => 'mapped']);

        $this->assertSame(10, $obj->id);
        $this->assertSame('mapped', $obj->name);
        $this->assertSame(['id' => 10, 'name' => 'mapped'], $obj->to());
    }

    public function testInheritedStaticAndReadonlyProperties(): void
    {
        $obj = InheritedReadonlyStaticVo::from([
            'value' => 1,
            'parentReadonly' => 99,
            'counter' => 77,
        ]);

        $this->assertSame(1, $obj->value);
        $this->assertSame(5, $obj->parentReadonly);
        $this->assertSame(10, ReadonlyStaticParentVo::$counter);

        $arr = $obj->to();
        $this->assertSame(1, $arr['value']);
        $this->assertSame(5, $arr['parentReadonly']);
        $this->assertArrayNotHasKey('counter', $arr);
    }

    public function testReadonlyNestedAndListExportedByTo(): void
    {
        $obj = ReadonlyNestedVo::from([
            'inner' => ['id' => 99, 'title' => 'ignored'],
            'items' => [['id' => 88, 'title' => 'ignored']],
        ]);

        $this->assertSame([
            'inner' => ['id' => 1, 'title' => 'inner'],
            'items' => [['id' => 2, 'title' => 'item']],
        ], $obj->to());
    }

    public function testReadonlyFromManySkipsReadonlyFields(): void
    {
        $list = ReadonlyPropertyVo::fromMany([
            ['value' => 1, 'immutable' => 99],
            '{"value":2,"immutable":88}',
        ]);

        $this->assertCount(2, $list);
        $this->assertSame(1, $list[0]->value);
        $this->assertSame(7, $list[0]->immutable);
        $this->assertSame(2, $list[1]->value);
        $this->assertSame(7, $list[1]->immutable);
        $this->assertSame([
            ['value' => 1, 'immutable' => 7],
            ['value' => 2, 'immutable' => 7],
        ], ReadonlyPropertyVo::toMany($list));
    }

    public function testFromNullValueAssignedWhenNullable(): void
    {
        $obj = VoMapper::from([
            'intVal' => null,
            'stringVal' => null,
            'arrayVal' => null,
        ], NullableVo::class);

        $this->assertNull($obj->intVal);
        $this->assertNull($obj->stringVal);
        $this->assertNull($obj->arrayVal);
    }

    public function testFromNullValueSkippedWhenNonNullable(): void
    {
        $obj = VoMapper::from(['count' => null], DefaultValueVo::class);

        // count is non-nullable and has default=7: null is ignored and the default is kept.
        $this->assertSame(7, $obj->count);
    }

    public function testIgnoreSkipsBothDirections(): void
    {
        $obj = VoMapper::from([
            'visible' => 'shown',
            'secret' => 'should be ignored',
        ], IgnoreVo::class);

        $this->assertSame('shown', $obj->visible);
        $this->assertSame('hidden', $obj->secret); // Still the default value; unchanged.

        $arr = VoMapper::to($obj);
        $this->assertSame(['visible' => 'shown'], $arr);
        $this->assertArrayNotHasKey('secret', $arr);
    }

    public function testVoNameMapsBothDirections(): void
    {
        $obj = VoMapper::from([
            'user_id' => 99,
            'plain' => 'hi',
        ], NamedVo::class);

        $this->assertSame(99, $obj->userId);
        $this->assertSame('hi', $obj->plain);

        $arr = VoMapper::to($obj);
        $this->assertSame(['user_id' => 99, 'plain' => 'hi'], $arr);
    }

    public function testSnakeToCamelMapping(): void
    {
        $obj = VoMapper::from([
            'userId' => 1,
            'userName' => 'alice',
            'id' => 100, // VoName takes precedence over snakeToCamel.
        ], SnakeToCamelVo::class);

        $this->assertSame(1, $obj->user_id);
        $this->assertSame('alice', $obj->user_name);
        $this->assertSame(100, $obj->primary_id);

        $arr = VoMapper::to($obj);
        $this->assertSame([
            'userId' => 1,
            'userName' => 'alice',
            'id' => 100,
        ], $arr);
    }

    public function testCamelToSnakeMapping(): void
    {
        $obj = VoMapper::from([
            'user_id' => 1,
            'user_name' => 'alice',
        ], CamelToSnakeVo::class);

        $this->assertSame(1, $obj->userId);
        $this->assertSame('alice', $obj->userName);

        $arr = VoMapper::to($obj);
        $this->assertSame([
            'user_id' => 1,
            'user_name' => 'alice',
        ], $arr);
    }

    public function testBothNamingFlagsCamelToSnakeWins(): void
    {
        $obj = VoMapper::from(['user_id' => 5], BothNamingVo::class);
        $this->assertSame(5, $obj->userId);

        $arr = VoMapper::to($obj);
        $this->assertSame(['user_id' => 5], $arr);
    }

    public function testUnionScalarKeepsNativeTypeWhenInAllowedSet(): void
    {
        $obj = VoMapper::from([
            'idOrCode' => 42,
            'score' => 3.14,
        ], UnionScalarVo::class);

        $this->assertSame(42, $obj->idOrCode);
        $this->assertSame(3.14, $obj->score);

        $obj2 = VoMapper::from([
            'idOrCode' => 'abc',
            'score' => 7,
        ], UnionScalarVo::class);

        $this->assertSame('abc', $obj2->idOrCode);
        $this->assertSame(7, $obj2->score);
    }

    public function testUnionScalarFallsBackToFirstAllowedType(): void
    {
        $obj = VoMapper::from([
            'idOrCode' => true, // bool is not in int|string → fallback cast to the first priority 'int' = 1
        ], UnionScalarVo::class);

        $this->assertSame(1, $obj->idOrCode);
    }

    public function testUnionScalarNullable(): void
    {
        $obj = VoMapper::from(['score' => null], UnionScalarVo::class);
        $this->assertNull($obj->score);
    }

    public function testNestedVoConverts(): void
    {
        $obj = VoMapper::from([
            'name' => 'parent',
            'inner' => ['id' => 1, 'title' => 'child'],
            'maybeInner' => null,
        ], NestedVo::class);

        $this->assertSame('parent', $obj->name);
        $this->assertInstanceOf(InnerVo::class, $obj->inner);
        $this->assertSame(1, $obj->inner->id);
        $this->assertSame('child', $obj->inner->title);
        $this->assertNull($obj->maybeInner);

        $arr = VoMapper::to($obj);
        $this->assertSame([
            'name' => 'parent',
            'inner' => ['id' => 1, 'title' => 'child'],
            'maybeInner' => null,
        ], $arr);
    }

    public function testListVoConverts(): void
    {
        $obj = VoMapper::from([
            'title' => 'list',
            'items' => [
                ['id' => 1, 'title' => 'a'],
                ['id' => 2, 'title' => 'b'],
            ],
        ], ListVo::class);

        $this->assertCount(2, $obj->items);
        $this->assertInstanceOf(InnerVo::class, $obj->items[0]);
        $this->assertSame(1, $obj->items[0]->id);
        $this->assertSame('b', $obj->items[1]->title);

        $arr = VoMapper::to($obj);
        $this->assertSame([
            'title' => 'list',
            'items' => [
                ['id' => 1, 'title' => 'a'],
                ['id' => 2, 'title' => 'b'],
            ],
        ], $arr);
    }

    public function testListVoRejectsSparseItems(): void
    {
        $obj = VoMapper::from([
            'items' => [0 => ['id' => 1], 2 => ['id' => 2]],
        ], ListVo::class);

        $this->assertSame([], $obj->items);
    }

    public function testListVoSkipsNonArrayItems(): void
    {
        $obj = VoMapper::from([
            'items' => [
                ['id' => 1, 'title' => 'ok'],
                'bad-string-item',
                ['id' => 2, 'title' => 'also-ok'],
            ],
        ], ListVo::class);

        $this->assertCount(2, $obj->items);
        $this->assertSame(1, $obj->items[0]->id);
        $this->assertSame(2, $obj->items[1]->id);
    }

    public function testRoundTripPreservesData(): void
    {
        $payload = [
            'name' => 'parent',
            'inner' => ['id' => 99, 'title' => 'child'],
            'maybeInner' => ['id' => 7, 'title' => 'maybe'],
        ];

        $obj = VoMapper::from($payload, NestedVo::class);
        $arr = VoMapper::to($obj);

        $this->assertSame($payload, $arr);
    }

    public function testCollectIntersectionTypeThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IntersectionType is not supported');
        self::collect(IntersectionVo::class);
    }

    public function testCollectDnfTypeThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IntersectionType is not supported');
        self::collect(DnfTypeVo::class);
    }

    public function testSelfTypeResolvesToDeclaringClass(): void
    {
        self::collect(SelfTypeVo::class);

        $vo = SelfTypeVo::from(['bad' => ['bad' => []]]);

        $this->assertInstanceOf(SelfTypeVo::class, $vo->bad);
        $this->assertInstanceOf(SelfTypeVo::class, $vo->bad->bad);
        $this->assertFalse(isset($vo->bad->bad->bad));
    }

    public function testParentTypeResolvesToParentClass(): void
    {
        self::collect(ParentTypeVo::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PlainParent is not annotated by #[Vo]');
        ParentTypeVo::from(['bad' => ['parentField' => 'x']]);
    }

    public function testParentTypeMapsAnnotatedParent(): void
    {
        $vo = ParentRefVo::from([
            'parentField' => 'child',
            'base' => ['parentField' => 'nested'],
        ]);

        $this->assertInstanceOf(ParentVo::class, $vo->base);
        $this->assertSame('nested', $vo->base->parentField);
        $this->assertSame('child', $vo->parentField);
        $this->assertSame([
            'base' => ['parentField' => 'nested'],
            'parentField' => 'child',
        ], $vo->to());
    }

    public function testCollectObjectUnionThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('union only supports scalar types');
        self::collect(ObjectUnionVo::class);
    }

    public function testCollectUnsupportedBuiltinThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('"iterable" is not supported');
        self::collect(UnsupportedTypeVo::class);
    }

    public function testCollectVoListWithNonArrayTypeThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('with #[VoList] must be declared as array, ?array, mixed or untyped');
        self::collect(VoListWrongTypeVo::class);
    }

    public function testChildVoInheritsParentPublicProperties(): void
    {
        $obj = VoMapper::from([
            'parentField' => 'parent-from-source',
            'renamed_in_parent' => 42,
            'parentSecret' => 'should-be-ignored',
            'childField' => 'child-from-source',
        ], ChildVo::class);

        $this->assertInstanceOf(ChildVo::class, $obj);
        $this->assertSame('parent-from-source', $obj->parentField);
        $this->assertSame(42, $obj->parentRenamed);
        // #[VoIgnore] on the parent class is also honored.
        $this->assertSame('hidden', $obj->parentSecret);
        $this->assertSame('child-from-source', $obj->childField);

        $arr = VoMapper::to($obj);
        // ReflectionClass::getProperties() order: the subclass's own properties come first, followed by inherited parent properties.
        $this->assertSame([
            'childField' => 'child-from-source',
            'parentField' => 'parent-from-source',
            'renamed_in_parent' => 42,
        ], $arr);
    }

    public function testUnannotatedChildIsNotCollected(): void
    {
        // The parent has #[Vo] but the child does not: PHP annotations are not inherited downward by default,
        // so no child entry appears in the Collector and from/to throw explicitly at runtime.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not annotated by #[Vo]');
        VoMapper::from(['parentField' => 'p', 'childField' => 'c'], UnannotatedChild::class);
    }

    public function testVoListAcceptsNullableArrayMixedAndUntyped(): void
    {
        $payload = [
            'nullableItems' => [['id' => 1, 'title' => 'a']],
            'mixedItems' => [['id' => 2, 'title' => 'b']],
            'untypedItems' => [['id' => 3, 'title' => 'c']],
        ];

        $obj = VoMapper::from($payload, ListMixedTypeVo::class);

        $this->assertCount(1, $obj->nullableItems);
        $this->assertInstanceOf(InnerVo::class, $obj->nullableItems[0]);
        $this->assertSame(1, $obj->nullableItems[0]->id);

        $this->assertIsArray($obj->mixedItems);
        $this->assertInstanceOf(InnerVo::class, $obj->mixedItems[0]);
        $this->assertSame(2, $obj->mixedItems[0]->id);

        $this->assertIsArray($obj->untypedItems);
        $this->assertInstanceOf(InnerVo::class, $obj->untypedItems[0]);
        $this->assertSame(3, $obj->untypedItems[0]->id);
    }

    public function testAbstractVoConvenienceMethods(): void
    {
        $payload = [
            'intVal' => 1,
            'floatVal' => 1.5,
            'stringVal' => 'x',
            'boolVal' => true,
            'arrayVal' => [],
            'mixedVal' => null,
        ];

        $vo = BasicVo::from($payload);

        $this->assertInstanceOf(BasicVo::class, $vo);
        $this->assertSame($payload, $vo->to());
        $this->assertSame($payload, $vo->toArray());
        $this->assertSame($payload, $vo->jsonSerialize());
        $this->assertSame(json_encode($payload), $vo->toJson());
        $this->assertSame(json_encode($payload), json_encode($vo));
        $this->assertSame(json_encode($payload), (string) $vo);

        // Static from() also accepts a JSON string.
        $this->assertSame($payload, BasicVo::from($vo->toJson())->to());
    }

    public function testFalsyValuesAreAssignedNotTreatedAsMissing(): void
    {
        $payload = [
            'intVal' => 0,
            'floatVal' => 0.0,
            'stringVal' => '',
            'boolVal' => false,
            'arrayVal' => [],
            'mixedVal' => '0',
        ];

        $vo = VoMapper::from($payload, BasicVo::class);

        $this->assertSame(0, $vo->intVal);
        $this->assertSame(0.0, $vo->floatVal);
        $this->assertSame('', $vo->stringVal);
        $this->assertFalse($vo->boolVal);
        $this->assertSame('0', $vo->mixedVal);
        $this->assertSame($payload, VoMapper::to($vo));
    }

    public function testFromScalarIgnoresArrayValue(): void
    {
        $vo = VoMapper::from([
            'intVal' => ['1'],
            'floatVal' => [2.5],
            'stringVal' => ['x'],
            'boolVal' => [],
        ], BasicVo::class);

        // Scalar properties receiving an array are skipped; mixed is always nullable and is assigned null when missing, per the rules.
        $this->assertSame(['mixedVal' => null], VoMapper::to($vo));
    }

    public function testFromScalarIgnoresObjectValue(): void
    {
        $vo = VoMapper::from([
            'intVal' => new stdClass(),
            'stringVal' => new stdClass(),
        ], BasicVo::class);

        $this->assertSame(['mixedVal' => null], VoMapper::to($vo));
    }

    public function testFromUnionIgnoresArrayAndObjectValue(): void
    {
        $vo = VoMapper::from([
            'idOrCode' => ['x'],
            'score' => new stdClass(),
        ], UnionScalarVo::class);

        $this->assertSame([], VoMapper::to($vo));
    }

    #[DataProvider('invalidJsonRootProvider')]
    public function testFromJsonRootMustDecodeToArray(string $json): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('VoMapper: invalid JSON');
        VoMapper::from($json, BasicVo::class);
    }

    public static function invalidJsonRootProvider(): array
    {
        return [
            'plain text' => ['not-a-json'],
            'json string' => ['"abc"'],
            'json number' => ['123'],
            'json null' => ['null'],
            'json bool' => ['true'],
        ];
    }

    public function testFromNestedIgnoresNonArrayValue(): void
    {
        $vo = VoMapper::from([
            'name' => 'parent',
            'inner' => 'bad',
            'maybeInner' => 42,
        ], NestedVo::class);

        $this->assertSame('parent', $vo->name);

        $arr = VoMapper::to($vo);
        $this->assertArrayNotHasKey('inner', $arr);
        $this->assertNull($arr['maybeInner']);
    }

    public function testNestedFromUsesDeclaredClass(): void
    {
        $vo = VoMapper::from(['parent' => ['parentField' => 'p']], HasParentVo::class);

        $this->assertInstanceOf(ParentVo::class, $vo->parent);
        $this->assertNotInstanceOf(ChildParentVo::class, $vo->parent);
        $this->assertSame(['parent' => ['parentField' => 'p']], VoMapper::to($vo));
    }

    public function testNestedToUsesActualClassPlan(): void
    {
        $vo = new HasParentVo();
        $vo->parent = new ChildParentVo();
        $vo->parent->parentField = 'p';

        // to() exports by the actual object class: the subclass's own properties first, inherited properties after.
        $this->assertSame([
            'parent' => [
                'childField' => 'child-default',
                'parentField' => 'p',
            ],
        ], VoMapper::to($vo));
    }

    public function testFromNestedNonVoClassThrows(): void
    {
        self::collect(NonVoNestedVo::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not annotated by #[Vo]');
        VoMapper::from(['target' => ['parentField' => 'x']], NonVoNestedVo::class);
    }

    public function testToNestedNonVoClassThrows(): void
    {
        self::collect(NonVoNestedVo::class);

        $vo = new NonVoNestedVo();
        $vo->target = new PlainParent();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not annotated by #[Vo]');
        VoMapper::to($vo);
    }

    public function testFromVoListIgnoresNonArrayOrAssociativeSource(): void
    {
        $fromScalar = VoMapper::from(['title' => 't', 'items' => 'bad'], ListVo::class);
        $this->assertSame([], $fromScalar->items);

        $fromAssoc = VoMapper::from(['items' => ['a' => ['id' => 1]]], ListVo::class);
        $this->assertSame([], $fromAssoc->items);
    }

    public function testToListKeepsScalarElementsAndExportsObjects(): void
    {
        $inner = new InnerVo();
        $inner->id = 5;
        $inner->title = 'x';

        $vo = new ListVo();
        $vo->title = 't';
        $vo->items = [$inner, 'raw', 42]; // @phpstan-ignore assign.propertyType (intentionally mixed elements)

        $this->assertSame([
            'title' => 't',
            'items' => [
                ['id' => 5, 'title' => 'x'],
                'raw',
                42,
            ],
        ], VoMapper::to($vo));
    }

    public function testExplicitNullForNullableVoListAssigned(): void
    {
        $vo = VoMapper::from([
            'nullableItems' => null,
            'mixedItems' => null,
            'untypedItems' => null,
        ], ListMixedTypeVo::class);

        $this->assertNull($vo->nullableItems);
        $this->assertNull($vo->mixedItems);
        $this->assertNull($vo->untypedItems);
        $this->assertSame([
            'nullableItems' => null,
            'mixedItems' => null,
            'untypedItems' => null,
        ], VoMapper::to($vo));
    }

    public function testVoNameEmptyFallsBackToNamingStrategy(): void
    {
        $vo = VoMapper::from([
            'some_field' => 1,
            'other_field' => 2,
        ], EmptyNameVo::class);

        $this->assertSame(1, $vo->someField);
        $this->assertSame(2, $vo->otherField);
        $this->assertSame(['some_field' => 1, 'other_field' => 2], VoMapper::to($vo));
    }

    public function testMixedPropertyPassesThroughAnyValue(): void
    {
        $object = new stdClass();
        $object->flag = true;

        $vo = VoMapper::from(['mixedVal' => $object], BasicVo::class);

        $this->assertSame($object, $vo->mixedVal);
        $this->assertSame($object, VoMapper::to($vo)['mixedVal']);

        // mixed is always nullable and is assigned null when missing, per the rules.
        $withoutMixed = VoMapper::from([], BasicVo::class);
        $this->assertSame(['mixedVal' => null], VoMapper::to($withoutMixed));
    }

    public function testCollectedPlansSurviveSerializeRoundTrip(): void
    {
        // Simulate Hyperf's scan cache: after serialize -> clear -> deserialize, mapping still works.
        $cached = VoMapperCollector::serialize();

        VoMapperCollector::clear();
        $this->assertNull(VoMapperCollector::getPlan(BasicVo::class));

        VoMapperCollector::deserialize($cached);

        $this->assertNotNull(VoMapperCollector::getPlan(BasicVo::class));
        $vo = VoMapper::from(['intVal' => '9'], BasicVo::class);
        $this->assertSame(9, $vo->intVal);
    }

    public function testConfigProviderRegistersCollector(): void
    {
        $config = (new ConfigProvider())();

        $this->assertContains(
            VoMapperCollector::class,
            $config['annotations']['scan']['collectors'],
        );
    }

    public function testWideVoRoundTripPreservesAllFieldKinds(): void
    {
        $payload = [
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

        $vo = VoMapper::from($payload + ['internal_token' => 'should-be-ignored'], WideVo::class);

        $this->assertSame(1, $vo->id);
        $this->assertSame('web', $vo->channel);   // Union type preserves the native string.
        $this->assertSame(3.5, $vo->score);       // Union type preserves the native float.
        $this->assertSame('Alice', $vo->displayName);
        $this->assertSame('hidden', $vo->internalToken); // #[VoIgnore] keeps the default.
        $this->assertInstanceOf(InnerVo::class, $vo->owner);
        $this->assertCount(2, $vo->items);
        $this->assertInstanceOf(InnerVo::class, $vo->items[1]);
        $this->assertSame($payload, VoMapper::to($vo));
    }

    public function testWideVoMissingFieldsUseDefaultsAndOmitUninitialized(): void
    {
        $vo = VoMapper::from(['id' => 5], WideVo::class);
        $arr = VoMapper::to($vo);

        $this->assertSame(5, $arr['id']);
        $this->assertArrayNotHasKey('owner', $arr);      // Mandatory nested object remains uninitialized.
        $this->assertArrayNotHasKey('internal_token', $arr); // #[VoIgnore] is not output.
        $this->assertSame('CNY', $arr['currency']);      // Default value is preserved.
        $this->assertNull($arr['remark']);               // Nullable missing value is set to null.
        $this->assertNull($arr['deleted_at']);
        $this->assertSame([], $arr['items']);
    }

    public function testDeepNestingRoundTrip(): void
    {
        $payload = [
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

        $vo = VoMapper::from($payload, DeepLevel1Vo::class);

        $this->assertInstanceOf(DeepLevel2Vo::class, $vo->branch);
        $this->assertInstanceOf(DeepLevel3Vo::class, $vo->branch->node);
        $this->assertInstanceOf(DeepLevel4Vo::class, $vo->branch->node->leaf);
        $this->assertSame(1, $vo->branch->node->leaf->id);
        $this->assertSame(11, $vo->branch->node->leaves[0]->id);
        $this->assertInstanceOf(DeepLevel4Vo::class, $vo->branch->maybeNode->leaf);
        $this->assertSame(3, $vo->branches[0]->node->leaf->id);

        $this->assertSame($payload, VoMapper::to($vo));
    }

    public function testDeepNestingMissingAndNullAtDepth(): void
    {
        $vo = VoMapper::from([
            'title' => 't',
            'branch' => ['code' => 'c', 'node' => ['label' => 'only-label']],
        ], DeepLevel1Vo::class);

        $this->assertInstanceOf(DeepLevel2Vo::class, $vo->branch);
        $this->assertInstanceOf(DeepLevel3Vo::class, $vo->branch->node);

        // The required leaf at the deepest level is missing → not output; nullable and default values are filled per the rules.
        $this->assertSame([
            'title' => 't',
            'branch' => [
                'code' => 'c',
                'node' => [
                    'label' => 'only-label',
                    'maybeLeaf' => null,
                    'leaves' => [],
                ],
                'maybeNode' => null,
            ],
            'branches' => [],
        ], VoMapper::to($vo));

        $noBranch = VoMapper::from(['title' => 't'], DeepLevel1Vo::class);
        $this->assertArrayNotHasKey('branch', VoMapper::to($noBranch));
    }

    public function testFromManyMapsRowsAndJsonStrings(): void
    {
        $payload1 = [
            'intVal' => 1,
            'floatVal' => 1.5,
            'stringVal' => 'a',
            'boolVal' => true,
            'arrayVal' => [],
            'mixedVal' => null,
        ];
        $payload2 = [
            'intVal' => 2,
            'floatVal' => 2.5,
            'stringVal' => 'b',
            'boolVal' => false,
            'arrayVal' => ['x'],
            'mixedVal' => ['k' => 'v'],
        ];

        $list = VoMapper::fromMany([$payload1, json_encode($payload2)], BasicVo::class);

        $this->assertCount(2, $list);
        $this->assertInstanceOf(BasicVo::class, $list[0]);
        $this->assertSame(1, $list[0]->intVal);
        $this->assertSame(2, $list[1]->intVal);
        $this->assertSame('b', $list[1]->stringVal);
        $this->assertSame([$payload1, $payload2], BasicVo::toMany($list));
    }

    public function testFromManyWithAbstractVoHelper(): void
    {
        $payload = [
            'intVal' => 7,
            'floatVal' => 0.5,
            'stringVal' => 's',
            'boolVal' => true,
            'arrayVal' => [],
            'mixedVal' => null,
        ];

        $list = BasicVo::fromMany([$payload]);

        $this->assertCount(1, $list);
        $this->assertInstanceOf(BasicVo::class, $list[0]);
        $this->assertSame($payload, $list[0]->to());
    }

    public function testFromManyThrowsOnInvalidJsonRow(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('VoMapper: invalid JSON');
        VoMapper::fromMany(['not-a-json'], BasicVo::class);
    }

    public function testManyHandlesEmptyLists(): void
    {
        $this->assertSame([], VoMapper::fromMany([], BasicVo::class));
        $this->assertSame([], VoMapper::toMany([]));
    }

    public function testToManySupportsHeterogeneousVos(): void
    {
        $basicPayload = [
            'intVal' => 1,
            'floatVal' => 1.5,
            'stringVal' => 'a',
            'boolVal' => true,
            'arrayVal' => [],
            'mixedVal' => null,
        ];

        $basic = VoMapper::from($basicPayload, BasicVo::class);
        $named = NamedVo::from(['user_id' => 9, 'plain' => 'p']);

        $arrays = VoMapper::toMany([$basic, $named, $basic]);

        $this->assertCount(3, $arrays);
        $this->assertSame($basicPayload, $arrays[0]);
        $this->assertSame(['user_id' => 9, 'plain' => 'p'], $arrays[1]);
        $this->assertSame($basicPayload, $arrays[2]);
    }

    /**
     * Reads the #[Vo] attribute on a fixture via reflection and triggers collection.
     */
    private static function collect(string $className): void
    {
        $ref = new ReflectionClass($className);
        $attrs = $ref->getAttributes(Vo::class);
        if ($attrs === []) {
            throw new RuntimeException("Fixture {$className} missing #[Vo]");
        }
        /** @var Vo $vo */
        $vo = $attrs[0]->newInstance();
        $vo->collectClass($className);
    }
}
