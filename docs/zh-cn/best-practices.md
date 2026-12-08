# 最佳实践

**中文** | [English](../en/best-practices.md)

## 1. 何时使用 VoMapper

| 场景 | 建议 |
| --- | --- |
| 第三方 API 或业务接口的请求 / 响应结构，字段 > 3 或存在嵌套 | 使用 VoMapper |
| ≤ 3 个字段且无嵌套 | 直接用数组或表单对象更轻 |
| 需要大量自定义转换、日期格式化、严格校验 | 在 VoMapper 之上补充显式转换与 Hyperf Validation，或评估专用序列化器 |

## 2. 目录与命名

- 按来源与用途放置 VO，示例约定（按项目实际架构调整）：
  - 第三方 API 请求 / 响应：`app/Core/Utils/<Vendor>/` 或 `modules/Core/Utils/<Vendor>/`
  - 业务接口入参 / 出参：`app/Dto/<Domain>/` 或 `modules/Api/Dto/<Domain>/`
- 类名以 `Input` / `Output` / `Payload` / `Item` / `Response` 结尾表达方向语义
- 单类单文件，命名空间与目录一致

## 3. 属性设计

- **给属性显式默认值**：让 `to()` 输出完整且稳定；无默认值的 typed property 在源缺失时会「缺席」输出
- **可选字段用 nullable + null 默认**：语义直接对应「接口允许缺失」
- **必填字段给合理默认值**（`0` / `''`），或接受「未初始化 = 输出缺席」
- **避免 `mixed` / 无类型**，除非确实是任意 JSON 片段
- **避免声明 `DateTime` / Enum / 非 Vo 对象属性**（见 [limitations.md](limitations.md#23-非-vo-对象属性声明不报错运行期出错)）
- **避免 `public static` 属性**：该属性会被完全忽略。`readonly` 属性仅用于由构造器填充的值：`from` 会跳过它，`to` 仍会输出已初始化的值。
- **类型尽量具体**：`public int $status = 0;` 优于 `int|string`，减少运行期联合分支

## 4. 命名策略

- 以接口契约优先选择策略：
  - 接口键为 snake_case → `#[Vo(camelToSnake: true)]`
  - 接口键为 camelCase 而属性是下划线风格 → `#[Vo(snakeToCamel: true)]`
- 一个类只用一种策略；个别例外键用 `#[VoName]`：
  ```php
  #[VoName('amount')]     // 契约键 amount 与属性 totalAmount 不一致
  public string $totalAmount = '0.00';
  ```
- 同一接口的多个 DTO 保持同一契约风格，便于跨类阅读与审查

## 5. 嵌套与列表建模

- 嵌套结构建模为独立 Vo 类并复用；列表元素一律 `#[VoList(Xxx::class)]` 显式声明
- 层级建议不超过 3 层；更深的响应结构先由服务层裁剪再映射
- 列表元素类必须同样标注 `#[Vo]` 且处于扫描路径内

```php
#[Vo(camelToSnake: true)]
class OrderOutput extends AbstractVo
{
    public int $orderId = 0;

    /** @var OrderItemOutput[] */
    #[VoList(OrderItemOutput::class)]
    public array $items = [];
}
```

## 6. 与校验配合

VoMapper 不做校验，校验放在边界上。推荐「先校验原始数组，再映射」：

```php
$validator = $validationFactory->make($payload, [
    'order_id' => 'required|integer|min:1',
    'amount' => 'required|numeric',
    'items' => 'array',
    'items.*.sku_id' => 'required|integer',
    'items.*.quantity' => 'required|integer|min:1',
]);

if ($validator->fails()) {
    throw new InvalidArgumentException($validator->errors()->first());
}

$order = OrderOutput::from($payload);
```

也可以先 `from()` 再对 VO 字段执行跨字段业务规则（如金额合计校验）。

## 7. 错误处理

- `from(string)` 在 JSON 非法或根节点不是数组时抛 `RuntimeException`；**字段值无效不会抛错**——无效值被隐式转换，必须依赖校验层
- 「is not annotated by #[Vo]」视为编程 / 部署错误：为业务侧所有 VO 补充 `from` / `to` 冒烟测试
- 第三方响应先检查业务 envelope（code / msg / 签名等），确认成功后再映射数据体

## 8. 性能实践

- 生产开启 `scan_cacheable`，扫描缓存随部署生成，避免每个 worker 启动时重新扫描
- VO 目录纳入扫描路径，防止「部署成功、首次调用才报错」
- 已有数组时直接传数组，不要先 `json_encode` 再 `from(string)`（JSON 路径约为数组路径 2 倍耗时）
- 同一 VO 需要多次输出时缓存 `to()` 结果，不要在循环内重复调用
- 批量处理多行数据时使用 `fromMany()` / `toMany()`，避免循环调用 `from()` / `to()`（plan 查找只做一次，实测快约 4-9%）
- 规模参考（详见 [benchmarks.md](benchmarks.md)）：10 属性约 0.95-1.1 µs/次，22 属性宽表约 2.2-3.2 µs/次，4 层嵌套约 3.3-4.9 µs/次，列表约 0.23-0.32 µs/元素；计划内存约 1.37 KB/类，扫描缓存约 314 B/属性
- 单接口每秒数十万次以上的极端热路径可考虑手写结构；常规 API 场景该开销可忽略

## 9. 测试实践

- 单元测试使用 fixture + 手动收集（参考 `tests/VoMapperTest.php` 的 `collect()` 辅助方法）
- 覆盖点：标量强转、可选 / 缺失 / 多余字段、命名策略、嵌套、列表异常输入
- 修改组件逻辑时同步更新 `tests/` 用例，并在需要时重跑 `composer benchmark` 更新数据

## 10. 演进与兼容

- **新增字段**：老数据缺字段 → 保持默认值，天然向后兼容
- **重命名字段**：用 `#[VoName]` 固定契约键，PHP 属性名可自由演进
- **删除字段**：先确认所有下游未依赖 `to()` 输出键
- **注解不继承**：VO 继承体系中每个具体类都要标注 `#[Vo]`

## 11. 安全提示

- 对不可信 JSON 限制请求体大小；`json_decode` 默认最大深度 512，可按需降低
- 不要整包打印含敏感字段的 VO；用 `#[VoIgnore]` 排除内部字段，或显式挑选字段输出
- `to()` 只输出已初始化属性，但**不要把它当字段白名单安全控制**——按需投影输出
