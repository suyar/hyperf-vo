# 性能测试报告

**中文** | [English](../en/benchmarks.md)

## 1. 测试目标

- 量化收集期（编译与扫描缓存）的一次性成本
- 覆盖全部映射场景：标量、强转、nullable、缺失字段、联合类型、命名转换、VoName/VoIgnore、嵌套、VoList、继承、JSON、未初始化输出、多字段宽表、多层嵌套与批量映射
- 与手写映射、每次调用都反射扫描的朴素实现对比
- 给出容量规划参考（计划内存、扫描缓存大小、worker 启动成本）

## 2. 测试方法

### 2.1 代码结构（可复用）

```
benchmarks/
├── benchmark.php    入口：注册全部场景并输出 Markdown 报告
├── Bench.php        可复用基准框架：预热 + 多轮中位数 + 分组表格 + 静态指标 + ratio/speedup
├── Scenarios.php    场景注册表：registerCollection / registerFrom / registerTo 可独立复用
└── Fixtures/        基准专用 VO（独立命名空间，可被其他脚本复用）
```

- 新增场景只需在 `Scenarios` 对应分组增加一行 `run(...)`
- 其他基准脚本可复用 `Bench` 框架与任意分组（如只跑 `registerFrom()`）
- fixture 与单元测试隔离，形状针对性能度量设计

### 2.2 测试形状

| Fixture | 形状 | 用途 |
| --- | --- | --- |
| FlatVo | 10 属性 | 基准形状：标量 / nullable / array / mixed |
| CamelVo / SnakeVo | 5 / 3 属性 | 两种命名策略 |
| NamedVo / UnionVo / PartialVo | 3 / 3 / 2 属性 | VoName+VoIgnore / 联合类型 / 未初始化输出 |
| ReadonlyVo | 2 属性 | readonly 跳过 / 导出 |
| NestedVo / ListVo | 2 层嵌套 / 100 元素列表 | 嵌套与列表 |
| ChildVo | 继承 | 父子属性合并 |
| WideVo | 22 属性 | 多字段宽表：全类型 + 命名 + VoName/VoIgnore + 嵌套 + 列表 |
| DeepLevel1-4Vo | 4 层嵌套链，含嵌套列表 | 多层嵌套深度 |
| 批量场景 | 100 条 FlatVo | fromMany() / toMany() 对照循环调用 |

### 2.3 统计口径

- 计时：`hrtime(true)` 纳秒精度；每组 5 轮取中位数；每轮开始前执行 10% 迭代量的预热；每轮前 `gc_collect_cycles()`
- 场景注册前完成 fixture 收集，并对关键映射结果做正确性检查
- 内存指标：先预热收集一次（排除类加载与反射缓存开销），`clear()` 后测量重新收集的增量
- `composer benchmark` 使用 `-d opcache.enable_cli=1` 开启 CLI OPcache，并限制内存为 128M；CI 矩阵使用相同配置；直接执行 `php benchmarks/benchmark.php` 可得到 OPcache 关闭的参考数据
- 数据采集日期：2026-12-08

## 3. 测试环境

| 项 | 值 |
| --- | --- |
| CPU | 12th Gen Intel(R) Core(TM) i9-12900H（WSL2，x64） |
| PHP | 8.2.32 CLI NTS |
| OPcache | CLI 开启，JIT 关闭（与 CI 及典型生产环境一致） |
| memory_limit | 128M |
| 组件依赖 | hyperf/di 3.x、hyperf/contract、hyperf/stringable |

## 4. 场景清单

| 分组 | 覆盖场景 |
| --- | --- |
| 收集期与扫描缓存 | 编译（普通 / camelToSnake / 嵌套 / VoList / 22 属性宽表 / 4 层深链）、容器 serialize、容器 deserialize、计划类数量与属性总数、序列化大小、常驻内存 |
| 运行期 from | 数组全字段、标量字符串强转、JSON 入参、全部缺失、显式 null、readonly 属性跳过、联合类型原生保留、联合类型兜底强转、camelToSnake、snakeToCamel、VoName + VoIgnore、嵌套、100 元素 VoList、继承、22 属性宽表、4 层深嵌套、fromMany 批量与循环对照、手写基线、每次反射朴素基线 |
| 运行期 to | 全字段、未初始化属性跳过、readonly 导出、联合类型、camelToSnake、VoName + VoIgnore、嵌套、100 元素 VoList、继承、22 属性宽表、4 层深嵌套、toMany 批量与循环对照、toJson（含 json_encode）、手写基线 |

## 5. 主数据：composer benchmark（OPcache 开启，JIT 关闭）

### 5.1 收集期与扫描缓存

| 指标 | 数值 |
| --- | --- |
| 计划类数量 / 属性总数 | 16 / 72 |
| 计划容器序列化大小 | 22,134 B |
| 计划常驻内存 | 21,736 B |

| 场景 | 迭代 | 中位耗时 (µs/op) | 吞吐 (ops/s) |
| --- | --- | --- | --- |
| 编译 FlatVo（10 属性） | 20,000 | 6.662 | 150,108 |
| 编译 CamelVo（5 属性，camelToSnake） | 20,000 | 6.376 | 156,841 |
| 编译 NestedVo（4 属性，含嵌套） | 20,000 | 3.132 | 319,333 |
| 编译 ListVo（VoList） | 20,000 | 2.132 | 469,077 |
| 编译 WideVo（22 属性） | 20,000 | 17.943 | 55,732 |
| 编译深层链条（4 层 VO） | 10,000 | 10.944 | 91,370 |
| 计划容器 serialize | 5,000 | 12.038 | 83,070 |
| 计划容器 deserialize | 5,000 | 46.099 | 21,692 |

### 5.2 运行期 from

| 场景 | 迭代 | 中位耗时 (µs/op) | 吞吐 (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo（10 属性） | 100,000 | 0.795 | 1,258,644 |
| from(array) FlatVo（标量字符串入参强转） | 100,000 | 0.839 | 1,192,352 |
| from(JSON) FlatVo（含 json_decode） | 50,000 | 1.851 | 540,345 |
| from(array) 全部字段缺失（走默认值） | 100,000 | 0.540 | 1,851,156 |
| from(array) 显式 null（nullable / 非 nullable） | 100,000 | 0.548 | 1,824,690 |
| from(array) ReadonlyVo（readonly 跳过） | 100,000 | 0.262 | 3,814,851 |
| from(array) 联合类型保持原生类型 | 100,000 | 0.525 | 1,905,591 |
| from(array) 联合类型兜底强转 | 100,000 | 0.489 | 2,043,480 |
| from(array) camelToSnake 命名 | 100,000 | 0.479 | 2,087,280 |
| from(array) snakeToCamel 命名 | 100,000 | 0.360 | 2,775,635 |
| from(array) VoName + VoIgnore | 100,000 | 0.307 | 3,262,163 |
| from(array) NestedVo（1 嵌套 + 1 nullable 嵌套） | 50,000 | 0.977 | 1,023,451 |
| from(array) ListVo（100 个元素） | 5,000 | 28.463 | 35,133 |
| from(array) 继承 VO（父子属性合并） | 50,000 | 0.355 | 2,818,857 |
| from(array) WideVo（22 属性） | 50,000 | 2.532 | 395,018 |
| from(array) 深嵌套（4 层 + 嵌套列表） | 20,000 | 3.846 | 259,982 |
| fromMany() 100 条（批量入口） | 1,000 | 74.612 | 13,402 |
| 循环 from() × 100（批量对照） | 1,000 | 80.472 | 12,426 |
| from(array) FlatVo（手写基线） | 100,000 | 0.150 | 6,678,284 |
| from(array) FlatVo（每次反射朴素基线） | 20,000 | 1.561 | 640,439 |

### 5.3 运行期 to

| 场景 | 迭代 | 中位耗时 (µs/op) | 吞吐 (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo（10 属性） | 100,000 | 0.616 | 1,622,182 |
| to() PartialVo（跳过未初始化属性） | 100,000 | 0.213 | 4,702,853 |
| to() ReadonlyVo（readonly 导出） | 100,000 | 0.246 | 4,072,255 |
| to() UnionVo（联合类型） | 100,000 | 0.279 | 3,583,810 |
| to() camelToSnake 命名 | 100,000 | 0.384 | 2,603,146 |
| to() VoName + VoIgnore | 100,000 | 0.238 | 4,195,364 |
| to() NestedVo | 50,000 | 0.750 | 1,332,945 |
| to() ListVo（100 个元素） | 5,000 | 20.914 | 47,815 |
| to() 继承 VO | 50,000 | 0.286 | 3,490,948 |
| to() WideVo（22 属性） | 50,000 | 1.908 | 524,160 |
| to() 深嵌套（4 层 + 嵌套列表） | 20,000 | 3.147 | 317,736 |
| toMany() 100 条（批量入口） | 1,000 | 55.767 | 17,931 |
| 循环 to() × 100（批量对照） | 1,000 | 63.908 | 15,647 |
| toJson() FlatVo（含 json_encode） | 50,000 | 1.111 | 900,259 |
| to() FlatVo（手写基线） | 100,000 | 0.096 | 10,373,891 |

**摘要**：from(array) 为手写基线的 5.31 倍耗时；to() 为 6.40 倍；from(array) 比每次反射朴素实现快 1.97 倍。

## 6. 数据解读

1. **运行期开销在微秒级**：`from(array)` FlatVo 约 0.80 µs/次（单进程约 126 万次/秒），`to()` 约 0.62 µs/次（约 162 万次/秒）。
2. **与手写基线对比**：`from` 约为手写的 5.3 倍耗时，`to` 约 6.4 倍；绝对差约 0.52-0.65 µs。相比「每次调用反射扫描」的朴素实现快约 1.97 倍，且额外提供命名转换、联合类型、嵌套与列表语义。
3. **整数 kind / scalar 分派与原生强转**：`PropertyKind` 与 `ScalarType` 均使用 int 常量，运行期 switch 与联合类型判断不再比较枚举对象；命名转换（0.36-0.48 µs）、VoName+VoIgnore（约 0.31 µs）、继承（约 0.36 µs）等分路径均在亚微秒级。readonly 属性在收集期从 from 计划中剔除，热路径无额外分支；专用 ReadonlyVo 场景为 from 0.26 µs、to 0.25 µs。
4. **合并存在性查找的取舍**：`??` 合并「判空 + 取值」使常规字段路径只做一次哈希查找，全字段场景受益明显；缺失/null 密集的极端载荷略慢（0.54-0.55 µs），实际接口载荷以字段存在为主，整体收益为正。
5. **宽表近似线性**：WideVo（22 属性、含嵌套与列表）`from` 2.53 µs（约 0.12 µs/属性），`to` 1.91 µs（约 0.09 µs/属性）。
6. **多层嵌套近似线性**：4 层嵌套链（10 个对象、33 个属性、含嵌套列表）`from` 3.85 µs（约 0.12 µs/属性），`to` 3.15 µs（约 0.10 µs/属性）。层级加深的成本主要来自对象数量而非层数本身。
7. **JSON 路径**：约 1.85 µs/次，为数组路径的约 2.3 倍，`json_decode` 占主导。能传数组时不要传 JSON。
8. **列表按元素线性**：100 元素列表 `from` 约 28.5 µs（约 0.28 µs/元素），`to` 约 20.9 µs（约 0.21 µs/元素）。
9. **批量入口减少 plan 查找**：`fromMany()` 100 条 74.6 µs，较循环 `from()`（80.5 µs）快约 7%；`toMany()` 100 条 55.8 µs，较循环 `to()`（63.9 µs）快约 13%。批量 API 在批次内只做一次 plan 查找，实际收益取决于 plan 查找在总耗时中的占比。
10. **收集期一次性成本**：编译 2.1-17.9 µs/类；包含 readonly fixture 的 16 类 / 72 属性计划容器序列化 22,134 B（约 307 B/属性）、反序列化约 46 µs（每个 worker 一次）、常驻内存约 21.7 KB（约 1.36 KB/类）。整数 kind 与 scalar 值保持较低的计划开销；新增 readonly fixture 为基准集增加 1 个类和 2 个属性。
11. **稳定性**：重复运行偏差约 ±5-8%（中位数统计，WSL2 环境）。

## 7. 容量规划参考

按实测均值（每类约 1.35 KB 序列化、约 1.33 KB 常驻内存、约 307 B/属性、反序列化约 2.1 µs/KB）线性外推：

| VO 规模（约） | 扫描缓存 | 每 worker 计划内存 | worker 启动反序列化（估） |
| --- | --- | --- | --- |
| 16 类 / 72 属性（实测） | 21.6 KB | 21 KB | 46 µs |
| 100 类 / 470 属性 | ~135 KB | ~133 KB | ~0.29 ms |
| 1000 类 / 4700 属性 | ~1.32 MB | ~1.30 MB | ~2.9 ms |

正常业务规模（百级 VO 类）下，缓存与内存均为百 KB 级，对 worker 启动时间的影响在亚毫秒级。

## 8. 结论与优化建议

- 常规 API 场景（请求预算数十至数百 µs）中，映射开销占比 <2%，无需专项优化；宽表、深嵌套与批量场景同样保持微秒级
- 优化优先级：
  1. 直接传数组而非 JSON 字符串
  2. 批量场景使用 `fromMany()` / `toMany()`，复用 `to()` 结果，避免循环内重复导出
  3. 生产开启 `scan_cacheable`
- 运行期 kind 与 scalar 分派均使用整数常量；热路径应保持无枚举/对象比较、无反射
- 若存在每秒百万级映射的极端热路径，可对该结构改用手写映射；闭包/代码生成方案能进一步降低运行期开销，但需自行承担生成器复杂度与扫描缓存兼容成本

## 9. 复现方式

```bash
composer install
composer benchmark   # 启用 CLI OPcache（JIT 关闭）

# OPcache 关闭参考
php benchmarks/benchmark.php
```

注：性能数据与硬件、PHP 版本、OPcache 配置相关，建议在目标部署环境复测。
