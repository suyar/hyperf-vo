# 使用限制

**中文** | [English](../en/limitations.md)

本文档列出 VoMapper 的边界与不支持场景。类型解析类限制在**收集期**抛出异常（部署或扫描时即可发现）；转换语义类限制在**运行期**静默处理（不抛错），需要业务侧配合校验。

## 1. 类级限制

| 限制 | 说明 |
| --- | --- |
| 必须标注 `#[Vo]` | 注解不继承，继承层级中每个具体类都要标注；否则运行期抛「is not annotated by #[Vo]」 |
| 必须可无参实例化 | 无构造器，或所有构造参数都有默认值；有必填构造参数会实例化失败 |
| 只映射 `public` 属性 | `private` / `protected` 属性被忽略 |
| `public static` 属性会被忽略 | 收集期不会加入执行计划；`from` / `to` 均不读写该属性 |
| `readonly` 属性不参与 `from` | `from` 跳过该属性；`to` 按常规规则输出已初始化的 public readonly 属性。未初始化的 readonly 属性不会输出 |
| 不支持 PHP 8.4 的非对称可见性与只读钩子属性 | `public private(set)` / `public protected(set)` 属性，以及只有 `get` 钩子的属性仍会被当作可写属性收集；`from` 写入该属性时（payload 含对应键，或属性可空且键缺失而被置为 `null`）抛出 PHP 原生 `Error`（如 `Cannot modify private(set) property`），而非 VoMapper 异常。请改用 `readonly`，或用 `#[VoIgnore]` 排除 |
| 类必须位于扫描路径 | 见 [usage.md 2.3](usage.md#23-扫描路径必须检查)；脱离扫描时需手动 `collectClass()` |

## 2. 类型限制

### 2.1 支持的类型

`int` / `float` / `string` / `bool`（含 nullable）、标量联合类型（含 `null`）、`array`、`mixed`、无类型、`#[Vo]` 嵌套对象、`self` / `parent`（解析为声明类/父类）、`#[VoList]` 列表。

`self` / `parent` 分别解析为声明属性的类及其父类；解析后的类仍必须标注 `#[Vo]` 并完成收集。`self` 允许递归类型，但传给 `to()` 的对象图必须无环（见 3.3）。

### 2.2 不支持的类型（收集期抛异常）

| 声明 | 异常 |
| --- | --- |
| `iterable` / `object` / `callable` / `true` / `false` | `type "xxx" is not supported` |
| 对象参与联合类型（如 `InnerVo\|string`、`DateTime\|null` 中对象为联合成员） | `union only supports scalar types ...` |
| 交叉类型（IntersectionType，含 PHP 8.2 DNF 类型中的交叉成员） | `IntersectionType is not supported` |
| `#[VoList]` 标注在非 `array` / `mixed` / 无类型属性上 | `with #[VoList] must be declared as array, ?array, mixed or untyped` |

`static` / `void` / `never` 不能声明为属性类型，不参与收集。

### 2.3 非 Vo 对象属性（声明不报错，运行期出错）

`DateTime`、Enum、自定义类等非内建类型会被编译器当作**嵌套 Vo** 处理：

- `from`：源值为数组 → 运行期抛 `is not annotated by #[Vo]`；源值为非数组（如日期字符串）→ 静默忽略
- `to`：属性值为对象 → 运行期抛 `is not annotated by #[Vo]`
- `self` / `parent` 解析到未标注 `#[Vo]` 的类时，同样遵循上述规则

结论：不要在 VO 中声明非 `#[Vo]` 对象类型属性，日期 / 枚举请在映射前后自行转换。

## 3. 转换语义限制

### 3.1 无校验

VoMapper 只做类型转换，不做任何业务或格式校验：

- 非法值被 PHP 强转静默失真：`'abc'` → `0`、`'12abc'` → `12`、`'0'` → `false`
- 不存在 required 概念：缺字段是合法输入
- 多余字段静默忽略，无法配置为「严格模式」报错
- 需要校验时使用 Hyperf Validation，见 [best-practices.md](best-practices.md#6-与校验配合)

### 3.2 静默跳过场景

| 场景 | 行为 |
| --- | --- |
| 标量属性收到数组 / 对象值 | 跳过赋值，保持默认值或未初始化 |
| 非 nullable 属性收到显式 null | 跳过赋值，保持默认值或未初始化 |
| `#[Vo]` 嵌套属性收到非数组值 | 跳过赋值 |
| `#[VoList]` 源值不是纯 list | 整体跳过，保持默认值 |
| `#[VoList]` 元素不是数组 | 该元素被跳过 |

### 3.3 无扩展钩子

- 无自定义转换器、getter / setter、序列化钩子；唯一键级定制是 `#[VoName]`
- 无循环引用检测：`to()` 遇到自引用对象图（包括 `self` 类型属性）会无限递归直至栈溢出；VO 对象图应保持树状
- 不支持构造器注入、懒加载、ORM 关联等能力

## 4. 命名限制

| 限制 | 说明 |
| --- | --- |
| 两个命名开关互斥 | `snakeToCamel` 与 `camelToSnake` 同时为 `true` 时仅 `camelToSnake` 生效，不报错 |
| 单类单策略 | 一个类只能选择一种整体策略，个别键用 `#[VoName]` 处理例外 |
| `#[VoName]` 双向生效 | 不能只改 `from` 或只改 `to` 的方向 |
| 键冲突不检测 | 多个属性映射到同一键：`from` 时同源值分别赋给各属性；`to` 时后遍历到的属性覆盖前面的值，无告警 |

## 5. 列表限制

- 源值必须是纯 list（键 `0..n-1` 连续）；稀疏数组、关联数组整体忽略
- 元素类型由 `#[VoList]` 固定；`from` 时按声明类构造，不做元素级多态
- `to` 时元素按实际对象类导出（支持子类），但实际类必须已标注 `#[Vo]` 并完成收集

## 6. 运行环境限制

| 限制 | 说明 |
| --- | --- |
| 依赖注解收集 | 必须先完成扫描或手动 `collectClass()`，运行期只读计划 |
| 扫描路径覆盖 | VO 目录必须在 `annotations.scan.paths` 内，否则运行期首次映射才暴露错误 |
| 每 worker 独立内存 | 计划常驻每个 worker 进程（实测约 1.4 KB/类），不跨进程共享；数量级很小，正常项目无需关注 |
| 扫描缓存随 VO 增长 | 序列化约 314 B/属性；数百个 VO 类约百 KB 级 |
| 文件变更触发增量重扫 | 开发模式（未开 `scan_cacheable`）下修改 VO 文件会触发扫描，影响当次请求延迟 |
| 不依赖容器 | 组件本身可脱离 Hyperf 应用运行，但需按 [usage.md 第 8 节](usage.md#8-在非-hyperf-上下文使用脚本--单元测试)手动收集 |

## 7. 能力边界（不做什么）

- 不生成、不校验业务规则
- 不自动转换 `DateTime` / Enum / 集合对象
- 不支持序列化策略定制（日期格式、小数精度等）
- 不支持 JSON Schema / OpenAPI 生成
- 不作为 ORM 实体或关联模型的映射层
