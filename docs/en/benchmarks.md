# Performance Benchmark Report

**English** | [中文](../zh-cn/benchmarks.md)

## 1. Benchmark Goals

- Quantify the one-time cost of collection (compilation and scan cache)
- Cover all mapping scenarios: scalars, coercion, nullable, missing fields, union types, naming conversion, VoName/VoIgnore, nesting, VoList, inheritance, JSON, uninitialized output, wide multi-field tables, multi-level nesting and batch mapping
- Compare against handwritten mapping and a naive implementation that rescans via reflection on every call
- Provide capacity-planning references (plan memory, scan cache size, worker startup cost)

## 2. Methodology

### 2.1 Code layout (reusable)

```
benchmarks/
├── benchmark.php    Entry point: registers all scenarios and outputs a Markdown report
├── Bench.php        Reusable benchmark framework: warm-up + multi-round median + grouped tables + static metrics + ratio/speedup
├── Scenarios.php    Scenario registry: registerCollection / registerFrom / registerTo are reusable on their own
└── Fixtures/        Benchmark-only VOs (separate namespace, reusable by other scripts)
```

- To add a scenario, add one `run(...)` line to the corresponding group in `Scenarios`
- Other benchmark scripts can reuse the `Bench` framework and any group (e.g. run only `registerFrom()`)
- Fixtures are isolated from unit tests; their shapes are designed for performance measurement

### 2.2 Test shapes

| Fixture | Shape | Purpose |
| --- | --- | --- |
| FlatVo | 10 properties | Baseline shape: scalars / nullable / array / mixed |
| CamelVo / SnakeVo | 5 / 3 properties | The two naming strategies |
| NamedVo / UnionVo / PartialVo | 3 / 3 / 2 properties | VoName+VoIgnore / union types / uninitialized output |
| NestedVo / ListVo | 2-level nesting / 100-element list | Nesting and lists |
| ChildVo | Inheritance | Parent + child properties merged |
| WideVo | 22 properties | Wide multi-field table: all types + naming + VoName/VoIgnore + nesting + lists |
| DeepLevel1-4Vo | 4-level nesting chain with nested lists | Multi-level nesting depth |
| Batch scenarios | 100 FlatVo rows | fromMany() / toMany() vs loop calls |

### 2.3 Measurement conventions

- Timing: `hrtime(true)` nanosecond resolution; median of 5 rounds per group; warm-up of 10% iterations before each round; `gc_collect_cycles()` before each round
- Fixtures are collected before scenarios are registered, and key mapping results are checked for correctness
- Memory metric: collect once as warm-up (excluding class loading and reflection-cache overhead), then `clear()` and measure the delta of a fresh collection
- `composer benchmark` enables CLI OPcache (`-d opcache.enable_cli=1`) and a 128M memory limit; the CI matrix uses the same settings; run `php benchmarks/benchmark.php` directly for an OPcache-off reference
- Data collected on: 2026-12-07

## 3. Environment

| Item | Value |
| --- | --- |
| CPU | 12th Gen Intel(R) Core(TM) i9-12900H (WSL2, x64) |
| PHP | 8.2.36 CLI NTS |
| OPcache | CLI enabled, JIT off (same as CI and typical production) |
| memory_limit | 128M |
| Component dependencies | hyperf/di 3.x, hyperf/contract, hyperf/stringable |

## 4. Scenario Inventory

| Group | Scenarios covered |
| --- | --- |
| Collection and scan cache | Compilation (regular / camelToSnake / nested / VoList / 22-property wide table / 4-level deep chain), container serialize, container deserialize, plan class count and total properties, serialized size, resident memory |
| Runtime from | Full-field array, scalar-string coercion, JSON input, all fields missing, explicit null, union type native preservation, union type fallback cast, camelToSnake, snakeToCamel, VoName + VoIgnore, nested, 100-element VoList, inheritance, 22-property wide table, 4-level deep nesting, fromMany batch vs loop, handwritten baseline, naive per-call reflection baseline |
| Runtime to | Full fields, uninitialized property skipping, union types, camelToSnake, VoName + VoIgnore, nested, 100-element VoList, inheritance, 22-property wide table, 4-level deep nesting, toMany batch vs loop, toJson (including json_encode), handwritten baseline |

## 5. Primary data: composer benchmark (OPcache enabled, JIT off)

### 5.1 Collection and scan cache

| Metric | Value |
| --- | --- |
| Plan classes / total properties | 15 / 70 |
| Serialized plan container size | 21,056 B |
| Resident plan memory | 20,584 B |

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| Compile FlatVo (10 properties) | 20,000 | 6.525 | 153,256 |
| Compile CamelVo (5 properties, camelToSnake) | 20,000 | 6.459 | 154,820 |
| Compile NestedVo (4 properties, with nesting) | 20,000 | 2.999 | 333,439 |
| Compile ListVo (VoList) | 20,000 | 2.105 | 475,152 |
| Compile WideVo (22 properties) | 20,000 | 17.711 | 56,463 |
| Compile deep chain (4-level VO) | 10,000 | 10.811 | 92,497 |
| Plan container serialize | 5,000 | 11.622 | 86,045 |
| Plan container deserialize | 5,000 | 45.866 | 21,802 |

### 5.2 Runtime from

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo (10 properties) | 100,000 | 0.856 | 1,168,729 |
| from(array) FlatVo (scalar-string input coercion) | 100,000 | 0.879 | 1,137,416 |
| from(JSON) FlatVo (including json_decode) | 50,000 | 1.897 | 527,035 |
| from(array) all fields missing (defaults) | 100,000 | 0.530 | 1,885,053 |
| from(array) explicit null (nullable / non-nullable) | 100,000 | 0.552 | 1,811,283 |
| from(array) union type preserving native types | 100,000 | 0.551 | 1,814,864 |
| from(array) union type fallback cast | 100,000 | 0.525 | 1,905,505 |
| from(array) camelToSnake naming | 100,000 | 0.501 | 1,994,876 |
| from(array) snakeToCamel naming | 100,000 | 0.385 | 2,596,521 |
| from(array) VoName + VoIgnore | 100,000 | 0.328 | 3,050,079 |
| from(array) NestedVo (1 nested + 1 nullable nested) | 50,000 | 1.020 | 980,615 |
| from(array) ListVo (100 elements) | 5,000 | 28.821 | 34,696 |
| from(array) inherited VO (parent + child properties merged) | 50,000 | 0.388 | 2,577,957 |
| from(array) WideVo (22 properties) | 50,000 | 2.684 | 372,600 |
| from(array) deep nesting (4 levels + nested lists) | 20,000 | 3.964 | 252,289 |
| fromMany() 100 rows (batch entry) | 1,000 | 75.269 | 13,285 |
| Loop from() × 100 (batch comparison) | 1,000 | 81.214 | 12,313 |
| from(array) FlatVo (handwritten baseline) | 100,000 | 0.149 | 6,701,390 |
| from(array) FlatVo (naive per-call reflection baseline) | 20,000 | 1.515 | 659,949 |

### 5.3 Runtime to

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo (10 properties) | 100,000 | 0.640 | 1,563,311 |
| to() PartialVo (skips uninitialized properties) | 100,000 | 0.218 | 4,595,779 |
| to() UnionVo (union types) | 100,000 | 0.286 | 3,491,808 |
| to() camelToSnake naming | 100,000 | 0.388 | 2,578,506 |
| to() VoName + VoIgnore | 100,000 | 0.246 | 4,057,410 |
| to() NestedVo | 50,000 | 0.763 | 1,310,395 |
| to() ListVo (100 elements) | 5,000 | 21.452 | 46,615 |
| to() inherited VO | 50,000 | 0.286 | 3,501,636 |
| to() WideVo (22 properties) | 50,000 | 2.031 | 492,348 |
| to() deep nesting (4 levels + nested lists) | 20,000 | 2.999 | 333,407 |
| toMany() 100 rows (batch entry) | 1,000 | 56.860 | 17,587 |
| Loop to() × 100 (batch comparison) | 1,000 | 62.982 | 15,877 |
| toJson() FlatVo (including json_encode) | 50,000 | 1.122 | 890,911 |
| to() FlatVo (handwritten baseline) | 100,000 | 0.091 | 10,972,381 |

**Summary**: from(array) takes 5.73× the time of the handwritten baseline; to() takes 7.02×; from(array) is 1.77× faster than the naive per-call reflection implementation.

## 6. Data Interpretation

1. **Runtime overhead is in the microsecond range**: `from(array)` FlatVo is about 0.86 µs/call (about 1.17 million calls/s per process); `to()` is about 0.64 µs/call (about 1.56 million/s).
2. **Comparison with the handwritten baseline**: `from` takes about 5.7× the handwritten time, `to` about 7.0×; the absolute difference is about 0.55-0.71 µs. It is about 1.77× faster than the naive "reflect on every call" implementation, while additionally providing naming conversion, union types, nesting and list semantics.
3. **Integer kind and scalar dispatch with native casts**: `PropertyKind` and `ScalarType` use integer constants, so runtime switches and union checks avoid enum instance comparisons; naming conversion (0.39-0.50 µs), VoName+VoIgnore (about 0.33 µs) and inheritance (about 0.39 µs) are all sub-microsecond.
4. **Trade-off of the merged existence lookup**: `??` combines "null check + value retrieval" so the regular field path performs only one hash lookup, clearly benefiting full-field scenarios; extreme payloads dense with missing/null values are slightly slower (0.53-0.55 µs), but real API payloads mostly contain present fields, so the overall benefit is positive.
5. **Wide tables are approximately linear**: WideVo (22 properties, including nesting and lists) `from` 2.68 µs (about 0.12 µs/property), `to` 2.03 µs (about 0.09 µs/property).
6. **Multi-level nesting is approximately linear**: the 4-level nesting chain (10 objects, 33 properties, including nested lists) `from` 3.96 µs (about 0.12 µs/property), `to` 3.00 µs (about 0.09 µs/property). The cost of deeper nesting comes mainly from the number of objects rather than the number of levels.
7. **JSON path**: about 1.90 µs/call, about 2.2× the array path, dominated by `json_decode`. Pass arrays whenever possible.
8. **Lists are linear per element**: a 100-element list `from` about 28.8 µs (about 0.29 µs/element), `to` about 21.5 µs (about 0.21 µs/element).
9. **Batch entry points reduce plan lookups**: `fromMany()` for 100 rows 75.3 µs, about 7% faster than looping `from()` (81.2 µs); `toMany()` for 100 rows 56.9 µs, about 10% faster than looping `to()` (63.0 µs). The batch APIs perform a single plan lookup per batch; the visible gain depends on how much of the total time is plan lookup.
10. **One-time collection cost**: compilation 2.1-17.7 µs/class; the plan container with 15 classes / 70 properties serializes to 21,056 B (about 301 B/property), deserializes in about 46 µs (once per worker), and uses about 20.6 KB resident memory (about 1.37 KB/class). Integer kind and scalar type values reduce the serialized plan by about 626 B (about 2.9%) versus the enum representation; resident memory is unchanged.
11. **Stability**: repeated runs deviate by about ±5-8% (median statistics, WSL2 environment).

## 7. Capacity Planning Reference

Extrapolating linearly from measured averages (about 1.40 KB serialized per class, about 1.37 KB resident memory per class, about 301 B/property, deserialization about 2.2 µs/KB):

| VO scale (approx.) | Scan cache | Plan memory per worker | Worker startup deserialization (est.) |
| --- | --- | --- | --- |
| 15 classes / 70 properties (measured) | 21.1 KB | 20 KB | 46 µs |
| 100 classes / 470 properties | ~140 KB | ~137 KB | ~0.31 ms |
| 1000 classes / 4700 properties | ~1.40 MB | ~1.37 MB | ~3.1 ms |

At normal business scale (hundreds of VO classes), both cache and memory are in the hundreds of KB, and the impact on worker startup is sub-millisecond.

## 8. Conclusions and Optimization Advice

- In normal API scenarios (request budgets of tens to hundreds of µs), mapping overhead accounts for <2% and needs no dedicated optimization; wide tables, deep nesting and batch scenarios also stay in the microsecond range
- Optimization priorities:
  1. Pass arrays directly instead of JSON strings
  2. Use `fromMany()` / `toMany()` for batch scenarios, reuse `to()` results, and avoid repeated exports inside loops
  3. Enable `scan_cacheable` in production
- Runtime kind and scalar dispatch use integer constants; keep hot paths free of enum/object comparisons and reflection
- If an extreme hot path requires millions of mappings per second, switch that structure to handwritten mapping; closure / code-generation approaches can further reduce runtime overhead, but you take on generator complexity and scan-cache compatibility costs

## 9. Reproduction

```bash
composer install
composer benchmark   # CLI OPcache enabled (JIT off)

# OPcache-off reference
php benchmarks/benchmark.php
```

Note: performance data depends on hardware, PHP version and OPcache configuration; re-measure in the target deployment environment.
