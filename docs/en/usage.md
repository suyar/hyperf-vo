# Usage Guide

**English** | [中文](../zh-cn/usage.md)

## 1. Requirements

| Dependency | Version | Notes |
| --- | --- | --- |
| PHP | >= 8.2 | Hyperf 3.2 baseline; uses `array_is_list()` |
| hyperf/di | ~3.2 | Annotation collectors and scan mechanism |
| hyperf/contract | ~3.2 | `Arrayable` / `Jsonable` contracts |
| hyperf/stringable | ~3.2 | `Str::snake()` / `Str::camel()` naming conversion |

The mapping logic itself does not depend on the container or Swoole coroutines, and can run outside a Hyperf application (see section 8).

## 2. Installation and Registration

### 2.1 Installation

The component has not been published to Packagist yet; include it through a Composer path repository:

```json
{
    "repositories": [
        { "type": "path", "url": "../vo-mapper" }
    ],
    "require": {
        "lying/vo-mapper": "*"
    }
}
```

### 2.2 Automatic registration

No extra configuration is required after installation. The component's `composer.json` declares `extra.hyperf.config`, so Hyperf automatically loads `Lying\VoMapper\ConfigProvider`, registers `VoMapperCollector` in `annotations.scan.collectors`, and `#[Vo]` classes are collected during startup.

If you copied the component source directly into your project (rather than installing it via Composer), register the collector manually:

```php
// config/autoload/annotations.php
return [
    'scan' => [
        'collectors' => [
            \Lying\VoMapper\VoMapperCollector::class,
        ],
    ],
];
```

### 2.3 Scan paths (must check)

`#[Vo]` classes must reside within the application's annotation scan paths; otherwise a runtime error "is not annotated by #[Vo]" is thrown. Hyperf scans only `app/` by default; modular directories must be added explicitly:

```php
// config/autoload/annotations.php
return [
    'scan' => [
        'paths' => [
            BASE_PATH . '/app',
            BASE_PATH . '/modules',
        ],
    ],
];
```

### 2.4 Production cache

In production, enable the annotation scan cache in `config/config.php` (`scan_cacheable` => true). Once enabled, collection results are written to `runtime/container/scan.cache` and deserialized when each worker starts, so no scanning or reflection occurs at runtime. The Hyperf skeleton's `composer.json` already clears this cache in `post-autoload-dump`, so the deployment flow needs no extra step.

## 3. Quick Start

### 3.1 Defining a VO

```php
use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoIgnore;
use Lying\VoMapper\Annotation\VoList;
use Lying\VoMapper\Annotation\VoName;

#[Vo]
class OrderItemOutput extends AbstractVo
{
    public int $skuId = 0;

    public int $quantity = 0;
}

#[Vo(camelToSnake: true)]
class OrderOutput extends AbstractVo
{
    public int $orderId = 0;

    #[VoName('amount')]
    public string $totalAmount = '0.00';

    /** @var OrderItemOutput[] */
    #[VoList(OrderItemOutput::class)]
    public array $items = [];

    #[VoIgnore]
    public string $internalNote = '';
}
```

Conventions:

- Annotate the class with `#[Vo]` and extend `AbstractVo`
- Mapped properties must be `public`; `private` / `protected` and `public static` properties are ignored. `readonly` properties are skipped by `from` but still exported by `to` when initialized.
- The class must be instantiable without arguments (no constructor, or all constructor parameters have default values)

### 3.2 Array → VO

```php
$order = OrderOutput::from([
    'order_id' => 1001,
    'amount' => '199.00',
    'items' => [
        ['sku_id' => 7, 'quantity' => 2],
        ['sku_id' => 9, 'quantity' => 1],
    ],
]);

var_dump($order->orderId);         // int(1001)
var_dump($order->items[0]->skuId); // int(7)
```

### 3.3 VO → array / JSON

```php
$array = $order->to();        // associative array
$array = $order->toArray();   // same as to() (Arrayable contract)
$json  = $order->toJson();    // JSON string
$json  = json_encode($order); // JsonSerializable
echo $order;                  // __toString() outputs JSON
```

### 3.4 JSON → VO

```php
$order = OrderOutput::from('{"order_id":1001,"amount":"199.00","items":[]}');
```

`from(string)` calls `json_decode($json, true)` internally, so:

- Any valid JSON object / array is accepted
- Invalid JSON throws `RuntimeException`
- JSON scalars (e.g. `"abc"`, `123`, `null`) decode to non-arrays and also throw `RuntimeException`

### 3.5 Batch mapping

Use the batch APIs `fromMany()` / `toMany()` for multi-row data: the plan is looked up once per batch, about 4-9% faster than calling `from()` / `to()` in a loop, and array rows and JSON string rows can be mixed.

```php
// Batch JSON / arrays → list of VOs (list<OrderOutput>)
$orders = OrderOutput::fromMany([
    ['order_id' => 1001, 'amount' => '199.00', 'items' => []],
    '{"order_id":1002,"amount":"99.00","items":[]}',
]);

// Batch VOs → list of arrays (list<array>); heterogeneous VOs are supported
$arrays = OrderOutput::toMany($orders);
```

- Use `from()` / `to()` for single-row mapping; the batch API is only for genuinely batched workloads
- `toMany()` shares one plan lookup for consecutive objects of the same class; heterogeneous lists switch plans by class
- If any row contains invalid JSON, `RuntimeException` is thrown (same as single-row `from(string)`)

## 4. Annotation Reference

### 4.1 #[Vo]

Class-level annotation that triggers collection-time compilation.

| Parameter | Default | Effect |
| --- | --- | --- |
| `snakeToCamel` | false | Data key `user_name` → property `userName` (when class properties use snake_case) |
| `camelToSnake` | false | Property `userName` → data key `user_name` (when output uses snake_case) |

- The two switches are mutually exclusive; when both are `true`, only `camelToSnake` takes effect (no error)
- Annotations are not inherited: subclasses must be annotated with `#[Vo]` again

### 4.2 #[VoName]

Property-level annotation for a custom key name. It applies in both directions for `from` / `to` and takes precedence over the class-level naming strategy:

```php
#[VoName('user_id')]
public int $userId = 0;
// from reads 'user_id', to outputs 'user_id'
```

### 4.3 #[VoIgnore]

Property-level annotation; both `from` / `to` skip the property: `from` does not write it, `to` does not output it.

### 4.4 #[VoList]

Property-level annotation declaring that array elements are of a given VO class:

```php
#[VoList(OrderItemOutput::class)]
public array $items = [];
```

- The property type must be `array` / `?array` / `mixed` / untyped, otherwise collection throws
- `from` requires the source value to be a pure list (keys starting at 0 and increasing consecutively); sparse arrays / associative arrays are ignored entirely
- Non-array elements are skipped
- On `to`, object elements in the array are exported recursively; non-object elements are output unchanged

## 5. Type Support Matrix

| PHP type declaration | Mapping kind | `from` behavior | `to` behavior |
| --- | --- | --- | --- |
| `int` / `float` / `string` / `bool` (including `?T`) | Scalar | Cast non-null values to the target type; explicit null on a nullable property stays null | Output unchanged |
| Scalar unions: `int\|string`, `int\|float\|null`, etc. | ScalarUnion | If the value's native scalar is in the set → preserved; otherwise cast by priority int → float → string → bool | Output unchanged |
| `array` (including `?array`) | ArrayType | Only arrays are assigned; non-arrays are ignored | Output unchanged |
| `mixed` / untyped | Mixed | Assigned as-is | Output unchanged |
| `#[Vo]` class | NestedVo | Recursively constructed when the value is an array; ignored otherwise | Object exported recursively as an array |
| `#[VoList(Foo::class)]` + `array` / `?array` / `mixed` / untyped | VoList | Constructed item by item when the value is a pure list (array elements only); ignored otherwise | Object elements exported recursively; non-objects unchanged |

Unsupported (collection throws): builtin types `iterable`, `object`, `callable`, `true`, `false`, etc.; objects participating in unions; intersection types (IntersectionType, including PHP 8.2 DNF types); `#[VoList]` on non-array properties. `static` / `void` / `never` cannot be declared as property types. See [limitations.md](limitations.md).

### 5.1 self / parent references

`self` and `parent` are resolved at collection time to the concrete declaring/parent class and mapped as ordinary nested VOs:

```php
#[Vo]
class TreeNode extends AbstractVo
{
    public string $name = '';

    public ?self $child = null;
}

#[Vo]
class BaseDto extends AbstractVo
{
    public string $id = '';
}

#[Vo]
class ChildDto extends BaseDto
{
    public ?parent $base = null;
}

$node = TreeNode::from(['name' => 'root', 'child' => ['name' => 'leaf']]);
$node->child instanceof TreeNode; // true

$dto = ChildDto::from(['id' => 'child', 'base' => ['id' => 'base']]);
$dto->base instanceof BaseDto; // true
```

- The resolved target class must be annotated with `#[Vo]` and already collected; otherwise `from` with an array value, or `to` with an object value, throws `is not annotated by #[Vo]`.
- For an inherited property, resolution uses the class that declares the property, not the subclass being mapped.
- `self` enables recursive types; keep the input depth finite. `to()` performs no circular-reference detection, so a cyclic object graph recurses until stack overflow.
- `self` / `parent` cannot be used as union members (object types in unions are unsupported).

## 6. Mapping Rules

### 6.1 from rules

| Source state | Behavior |
| --- | --- |
| Key exists and is not null | Assigned by type (scalar cast / array passthrough / nested recursion / list item construction) |
| Key exists and is null | nullable property → assigned null; non-nullable → skipped (keeps the default or stays uninitialized) |
| Key missing | Has default → keeps the default; otherwise nullable → assigned null; otherwise stays uninitialized |
| Extra keys | Silently ignored |

`readonly` properties are always skipped by `from`; `to` still outputs them when initialized.

If a non-nullable property has no default and no value is assigned (missing key, explicit null, or skipped invalid value), it stays uninitialized: `to()` omits it, while direct property access throws PHP's `Error: Typed property ... must not be accessed before initialization`.

### 6.2 to rules

- Only **initialized** public properties are output; uninitialized typed properties (no default and never assigned) do not appear in the result
- Properties explicitly assigned null are output as `null`
- Output keys follow `#[VoName]` / the naming strategy
- Nested objects are exported recursively; for `#[VoList]` arrays, object elements are exported recursively and non-object elements are output unchanged

### 6.3 Scalar casting

PHP implicit conversion is used, with no validation:

| Source value | Target int | Target float | Target string | Target bool |
| --- | --- | --- | --- | --- |
| `'123'` | 123 | 123.0 | `'123'` | true |
| `'12abc'` | 12 | 12.0 | `'12abc'` | true |
| `'abc'` | 0 | 0.0 | `'abc'` | true |
| `''` | 0 | 0.0 | `''` | false |
| `'0'` | 0 | 0.0 | `'0'` | false |
| `0` | 0 | 0.0 | `'0'` | false |
| `true` | 1 | 1.0 | `'1'` | true |

`null` is not passed through scalar casting: an explicit `null` for a nullable property such as `?int` is assigned as `null` and is never converted to `0`.

```php
#[Vo]
class CountVo extends AbstractVo
{
    public ?int $count = null;
}

CountVo::from(['count' => null])->count; // null
CountVo::from([])->count;                // null (default kept)
```

If the default is `0` (`public ?int $count = 0;`), a missing key keeps `0`, while an explicit `null` still assigns `null`.

Scalar properties receiving an array or object value skip the assignment (keeping the default / uninitialized) and do not throw. For strict validation, use Hyperf Validation before mapping; see [best-practices.md](best-practices.md#6-integration-with-validation).

### 6.4 Nesting and lists

```php
// Nested: the source value must be an array
'inner' => ['id' => 2, 'title' => 'child']   // → InnerVo instance

// List: the source value must be a pure list
'items' => [['id' => 1], ['id' => 2]]        // → array of InnerVo instances
'items' => [0 => ['id' => 1], 2 => ['id' => 2]] // sparse array → ignored entirely
'items' => [['id' => 1], 'bad', ['id' => 2]] // 'bad' is skipped; 2 elements remain
```

## 7. Inheritance

- Public properties of the parent class are collected into the subclass (annotations are not inherited; the subclass must be annotated with `#[Vo]` again)
- Output property order: the subclass's own properties first, inherited parent properties after (consistent with `ReflectionClass::getProperties()`)

## 8. Using Outside a Hyperf Context (scripts / unit tests)

When VO classes are outside the scan paths, or no Hyperf application is running, collect them manually before use:

```php
$attributes = (new ReflectionClass(MyVo::class))->getAttributes(\Lying\VoMapper\Annotation\Vo::class);
if ($attributes === []) {
    throw new RuntimeException('MyVo is missing #[Vo]');
}
$attributes[0]->newInstance()->collectClass(MyVo::class);

$vo = MyVo::from($payload);   // usable from here on
```

The component's own tests (`tests/VoMapperTest.php`) follow this pattern and can serve as a reference for business-side unit tests.

## 9. Troubleshooting

| Exception message | Cause |
| --- | --- |
| `VoMapper: X is not annotated by #[Vo]` | The class is not annotated with `#[Vo]`; it is outside the scan paths; scanning has not run and collection was not triggered manually; a subclass was not annotated again |
| `VoMapper: invalid JSON for X (...)` | `from(string)` received invalid JSON; or the decoded JSON is not an array (e.g. a scalar / null) |
| `VoMapper: X::$y IntersectionType is not supported` | The property is declared with an intersection type or a DNF union (PHP 8.2) |
| `VoMapper: X::$y union only supports scalar types (...) plus null, got "Z"` | The union contains an object or a non-scalar member |
| `VoMapper: X::$y type "Z" is not supported` | An unsupported builtin type such as `iterable` / `object` / `callable` is used |
| `VoMapper: X::$y with #[VoList] must be declared as array, ?array, mixed or untyped` | `#[VoList]` is applied to a non-array property |
| `VoMapper: property "y" has no nested Vo class` | Only occurs for manually constructed invalid plans; never during normal compilation |

## 10. Runtime Overhead

Each `from` / `to` call performs a single O(1) plan lookup, then loops over the compiled property plans to assign values, without reflection or naming-conversion computation. See [benchmarks.md](benchmarks.md) for measured data and interpretation.
