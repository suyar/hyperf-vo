# 使用文档

**中文** | [English](../en/usage.md)

## 1. 环境要求

| 依赖 | 版本 | 说明 |
| --- | --- | --- |
| PHP | >= 8.2 | Hyperf 3.2 基线；使用 `array_is_list()` |
| hyperf/di | ~3.2 | 注解收集器与扫描机制 |
| hyperf/contract | ~3.2 | `Arrayable` / `Jsonable` 契约 |
| hyperf/stringable | ~3.2 | `Str::snake()` / `Str::camel()` 命名转换 |

映射逻辑本身不依赖容器与 Swoole 协程，可以脱离 Hyperf 应用运行（见第 8 节）。

## 2. 安装与注册

### 2.1 安装

组件尚未发布到 Packagist，可通过 Composer 的 path 仓库引入：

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

### 2.2 自动注册

安装后无需额外配置。组件的 `composer.json` 声明了 `extra.hyperf.config`，Hyperf 会自动加载 `Lying\VoMapper\ConfigProvider`，将 `VoMapperCollector` 注册进 `annotations.scan.collectors`，`#[Vo]` 类在启动期完成收集。

如果你把组件源码直接拷贝进项目（非 Composer 安装），请手动注册收集器：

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

### 2.3 扫描路径（必须检查）

`#[Vo]` 类必须位于应用注解扫描路径内，否则运行期会抛「is not annotated by #[Vo]」。Hyperf 默认只扫描 `app/`；模块化目录需要自行追加：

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

### 2.4 生产缓存

生产环境建议在 `config/config.php` 开启注解扫描缓存（`scan_cacheable` => true）。开启后收集结果写入 `runtime/container/scan.cache`，每个 worker 启动时反序列化，运行期不再触发扫描与反射。Hyperf 骨架的 `composer.json` 已在 `post-autoload-dump` 中清理该缓存，部署流程无需额外处理。

## 3. 快速开始

### 3.1 定义 VO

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

约定：

- 类标注 `#[Vo]` 并继承 `AbstractVo`
- 参与映射的属性必须为 `public`；`private` / `protected` 与 `public static` 属性会被忽略。`readonly` 属性 `from` 时跳过，`to` 时已初始化的值仍正常输出。
- 类必须可无参实例化（无构造器，或所有构造参数都有默认值）

### 3.2 数组 → VO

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

### 3.3 VO → 数组 / JSON

```php
$array = $order->to();        // 关联数组
$array = $order->toArray();   // 同 to()（Arrayable 契约）
$json  = $order->toJson();    // JSON 字符串
$json  = json_encode($order); // JsonSerializable
echo $order;                  // __toString() 输出 JSON
```

### 3.4 JSON → VO

```php
$order = OrderOutput::from('{"order_id":1001,"amount":"199.00","items":[]}');
```

`from(string)` 内部执行 `json_decode($json, true)`，因此：

- 合法 JSON 对象 / 数组均可用
- 非法 JSON 抛 `RuntimeException`
- JSON 标量（如 `"abc"`、`123`、`null`）解码后不是数组，同样抛 `RuntimeException`

### 3.5 批量映射

多行数据处理使用批量 API `fromMany()` / `toMany()`：plan 查找在批次内只做一次，比循环调用 `from()` / `to()` 快约 4-9%，并支持数组行与 JSON 字符串行混用。

```php
// 批量 JSON / 数组 → VO 列表（list<OrderOutput>）
$orders = OrderOutput::fromMany([
    ['order_id' => 1001, 'amount' => '199.00', 'items' => []],
    '{"order_id":1002,"amount":"99.00","items":[]}',
]);

// 批量 VO → 数组列表（list<array>），支持异构 VO
$arrays = OrderOutput::toMany($orders);
```

- 单条映射仍使用 `from()` / `to()`，批量 API 仅用于确实成批处理的场景
- `toMany()` 对连续同类对象共享同一次 plan 查找；异构列表会按类切换
- 任一行 JSON 非法时抛 `RuntimeException`（与单条 `from(string)` 一致）

## 4. 注解参考

### 4.1 #[Vo]

类级注解，触发收集期编译。

| 参数 | 默认 | 作用 |
| --- | --- | --- |
| `snakeToCamel` | false | 数据键 `user_name` → 属性名 `userName`（类属性为下划线风格时适用） |
| `camelToSnake` | false | 属性名 `userName` → 数据键 `user_name`（输出下划线风格时适用） |

- 两个开关互斥；同时为 `true` 时仅 `camelToSnake` 生效（不报错）
- 注解不向下继承：子类必须重新标注 `#[Vo]`

### 4.2 #[VoName]

属性级注解，自定义键名，`from` / `to` 双向生效，优先于类级命名策略：

```php
#[VoName('user_id')]
public int $userId = 0;
// from 读取 'user_id'，to 输出 'user_id'
```

### 4.3 #[VoIgnore]

属性级注解，`from` / `to` 都跳过该属性：`from` 不写入，`to` 不输出。

### 4.4 #[VoList]

属性级注解，声明数组元素为某个 VO 类：

```php
#[VoList(OrderItemOutput::class)]
public array $items = [];
```

- 属性类型必须是 `array` / `?array` / `mixed` / 无类型，否则收集期抛异常
- `from` 要求源值为纯 list（键从 0 连续递增）；稀疏数组 / 关联数组整体忽略
- 元素中非数组项被跳过
- `to` 时数组中的对象元素递归导出，非对象元素原样输出

## 5. 类型支持矩阵

| PHP 类型声明 | 映射类型 | `from` 行为 | `to` 行为 |
| --- | --- | --- | --- |
| `int` / `float` / `string` / `bool`（含 `?T`） | Scalar | 非 null 值按目标类型强转；nullable 属性收到显式 null 时保持 null | 原样输出 |
| 标量联合：`int\|string`、`int\|float\|null` 等 | ScalarUnion | 值的原生标量在集合内 → 保留；否则按 int → float → string → bool 优先级强转 | 原样输出 |
| `array`（含 `?array`） | ArrayType | 仅数组赋值，非数组忽略 | 原样输出 |
| `mixed` / 无类型 | Mixed | 原样赋值 | 原样输出 |
| `#[Vo]` 类 | NestedVo | 值为数组时递归构造，非数组忽略 | 对象递归导出为数组 |
| `#[VoList(Foo::class)]` + `array` / `?array` / `mixed` / 无类型 | VoList | 纯 list 时逐项构造（仅数组元素），否则忽略 | 对象元素递归导出，非对象原样 |

不支持（收集期抛异常）：`iterable`、`object`、`callable`、`true`、`false` 等内建类型；对象参与联合类型；交叉类型（IntersectionType，含 PHP 8.2 DNF 类型）；`#[VoList]` 标注在非数组属性上。`static` / `void` / `never` 不能声明为属性类型。详见 [limitations.md](limitations.md)。

### 5.1 self / parent 引用

`self` 与 `parent` 在收集期解析为声明类/父类，并按普通嵌套 Vo 映射：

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

- 解析后的目标类必须标注 `#[Vo]` 并已完成收集；否则 `from` 收到数组值或 `to` 遇到对象值时抛 `is not annotated by #[Vo]`。
- 继承属性的解析以声明该属性的类为基准，而非当前被映射的子类。
- `self` 可用于递归类型，但输入深度必须有限；`to()` 不做循环引用检测，循环对象图会递归至栈溢出。
- `self` / `parent` 不能作为联合类型成员（对象参与联合类型不受支持）。

## 6. 映射规则

### 6.1 from 规则

| 源数据状态 | 行为 |
| --- | --- |
| 键存在且非 null | 按类型赋值（标量强转 / 数组透传 / 嵌套递归 / 列表逐项构造） |
| 键存在且为 null | 属性 nullable → 赋 null；非 nullable → 跳过（保持默认值或未初始化） |
| 键缺失 | 有默认值 → 保持默认；否则 nullable → 赋 null；否则保持未初始化 |
| 多余键 | 静默忽略 |

`readonly` 属性在 `from` 时始终跳过；`to` 时若已初始化则正常输出。

非 nullable 属性没有默认值且未获得赋值（键缺失、显式 null 或跳过非法值）时会保持未初始化：`to()` 不输出该属性，直接访问会抛 PHP `Error: Typed property ... must not be accessed before initialization`。

### 6.2 to 规则

- 只输出**已初始化**的 public 属性；未初始化的 typed property（无默认值且未被赋值）不出现在结果中
- 显式赋值为 null 的属性正常输出 `null`
- 输出键名按 `#[VoName]` / 命名策略确定
- 嵌套对象递归导出；`#[VoList]` 数组中的对象递归导出，非对象元素原样输出

### 6.3 标量强转

采用 PHP 隐式转换，不做合法性校验：

| 源值 | 目标 int | 目标 float | 目标 string | 目标 bool |
| --- | --- | --- | --- | --- |
| `'123'` | 123 | 123.0 | `'123'` | true |
| `'12abc'` | 12 | 12.0 | `'12abc'` | true |
| `'abc'` | 0 | 0.0 | `'abc'` | true |
| `''` | 0 | 0.0 | `''` | false |
| `'0'` | 0 | 0.0 | `'0'` | false |
| `0` | 0 | 0.0 | `'0'` | false |
| `true` | 1 | 1.0 | `'1'` | true |

`null` 不参与标量强转：nullable 属性（如 `?int`）收到显式 `null` 时直接赋 `null`，不会转换为 `0`。

```php
#[Vo]
class CountVo extends AbstractVo
{
    public ?int $count = null;
}

CountVo::from(['count' => null])->count; // null
CountVo::from([])->count;                // null（保留默认值）
```

若默认值为 `0`（`public ?int $count = 0;`），键缺失时保留 `0`，但显式 `null` 仍赋 `null`。

标量属性收到数组或对象值时会跳过赋值（保持默认值 / 未初始化），不会抛错。需要严格校验时请在映射前使用 Hyperf Validation，见 [best-practices.md](best-practices.md#6-与校验配合)。

### 6.4 嵌套与列表

```php
// 嵌套：源值必须是数组
'inner' => ['id' => 2, 'title' => 'child']   // → InnerVo 实例

// 列表：源值必须是纯 list
'items' => [['id' => 1], ['id' => 2]]        // → InnerVo 实例数组
'items' => [0 => ['id' => 1], 2 => ['id' => 2]] // 稀疏数组 → 整体忽略
'items' => [['id' => 1], 'bad', ['id' => 2]] // 'bad' 被跳过，保留 2 个元素
```

## 7. 继承

- 父类的 public 属性会被子类收集（注解不继承，子类必须重新标注 `#[Vo]`）
- 输出属性顺序：子类自身属性在前，父类继承属性在后（与 `ReflectionClass::getProperties()` 一致）

## 8. 在非 Hyperf 上下文使用（脚本 / 单元测试）

VO 类不在扫描路径内、或环境未启动 Hyperf 应用时，可在使用前手动收集：

```php
$attributes = (new ReflectionClass(MyVo::class))->getAttributes(\Lying\VoMapper\Annotation\Vo::class);
if ($attributes === []) {
    throw new RuntimeException('MyVo is missing #[Vo]');
}
$attributes[0]->newInstance()->collectClass(MyVo::class);

$vo = MyVo::from($payload);   // 之后可正常使用
```

组件自带测试（`tests/VoMapperTest.php`）即此模式，可用于编写业务侧单元测试。

## 9. 错误排查

| 异常信息 | 原因 |
| --- | --- |
| `VoMapper: X is not annotated by #[Vo]` | 类未标注 `#[Vo]`；不在扫描路径；未启动扫描且未手动 collect；子类未重新标注 |
| `VoMapper: invalid JSON for X (...)` | `from(string)` 收到非法 JSON；或 JSON 解码结果不是数组（如标量 / null） |
| `VoMapper: X::$y IntersectionType is not supported` | 属性声明为交叉类型或 DNF 联合（PHP 8.2） |
| `VoMapper: X::$y union only supports scalar types (...) plus null, got "Z"` | 联合类型包含对象或非标量成员 |
| `VoMapper: X::$y type "Z" is not supported` | 使用了 `iterable` / `object` / `callable` 等不支持的内建类型 |
| `VoMapper: X::$y with #[VoList] must be declared as array, ?array, mixed or untyped` | `#[VoList]` 标注在非数组属性上 |
| `VoMapper: property "y" has no nested Vo class` | 仅见于手工构造的异常计划，正常编译不会出现 |

## 10. 运行期开销

`from` / `to` 每次调用仅做一次 O(1) 的计划查找，随后按编译好的属性计划循环赋值，无反射、无命名转换计算。实测数据与解读见 [benchmarks.md](benchmarks.md)。
