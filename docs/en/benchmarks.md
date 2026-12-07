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
- Data collected on: 2026-12-07

## 3. Environment

| Item | Value |
| --- | --- |
| CPU | 12th Gen Intel(R) Core(TM) i9-12900H (WSL2, x64) |
| PHP | 8.2.32 CLI NTS |
| OPcache | Primary data uses CLI defaults (off); data with it enabled is included separately (JIT off) |
| memory_limit | 128M |
| Component dependencies | hyperf/di 3.x, hyperf/contract, hyperf/stringable |

## 4. Scenario Inventory

| Group | Scenarios covered |
| --- | --- |
| Collection and scan cache | Compilation (regular / camelToSnake / nested / VoList / 22-property wide table / 4-level deep chain), container serialize, container deserialize, plan class count and total properties, serialized size, resident memory |
| Runtime from | Full-field array, scalar-string coercion, JSON input, all fields missing, explicit null, union type native preservation, union type fallback cast, camelToSnake, snakeToCamel, VoName + VoIgnore, nested, 100-element VoList, inheritance, 22-property wide table, 4-level deep nesting, fromMany batch vs loop, handwritten baseline, naive per-call reflection baseline |
| Runtime to | Full fields, uninitialized property skipping, union types, camelToSnake, VoName + VoIgnore, nested, 100-element VoList, inheritance, 22-property wide table, 4-level deep nesting, toMany batch vs loop, toJson (including json_encode), handwritten baseline |

## 5. Primary data: default CLI (OPcache off)

### 5.1 Collection and scan cache

| Metric | Value |
| --- | --- |
| Plan classes / total properties | 15 / 70 |
| Serialized plan container size | 21,193 B |
| Resident plan memory | 20,584 B |

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| Compile FlatVo (10 properties) | 20,000 | 7.510 | 133,150 |
| Compile CamelVo (5 properties, camelToSnake) | 20,000 | 6.877 | 145,421 |
| Compile NestedVo (4 properties, with nesting) | 20,000 | 3.405 | 293,717 |
| Compile ListVo (VoList) | 20,000 | 2.369 | 422,159 |
| Compile WideVo (22 properties) | 20,000 | 20.125 | 49,689 |
| Compile deep chain (4-level VO) | 10,000 | 12.354 | 80,947 |
| Plan container serialize | 5,000 | 11.618 | 86,076 |
| Plan container deserialize | 5,000 | 49.326 | 20,273 |

### 5.2 Runtime from

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo (10 properties) | 100,000 | 0.834 | 1,198,609 |
| from(array) FlatVo (scalar-string input coercion) | 100,000 | 0.884 | 1,131,251 |
| from(JSON) FlatVo (including json_decode) | 50,000 | 1.953 | 511,907 |
| from(array) all fields missing (defaults) | 100,000 | 0.588 | 1,699,379 |
| from(array) explicit null (nullable / non-nullable) | 100,000 | 0.627 | 1,593,801 |
| from(array) union type preserving native types | 100,000 | 0.572 | 1,748,532 |
| from(array) union type fallback cast | 100,000 | 0.571 | 1,751,348 |
| from(array) camelToSnake naming | 100,000 | 0.534 | 1,873,237 |
| from(array) snakeToCamel naming | 100,000 | 0.392 | 2,549,390 |
| from(array) VoName + VoIgnore | 100,000 | 0.329 | 3,035,773 |
| from(array) NestedVo (1 nested + 1 nullable nested) | 50,000 | 0.994 | 1,006,133 |
| from(array) ListVo (100 elements) | 5,000 | 29.453 | 33,952 |
| from(array) inherited VO (parent + child properties merged) | 50,000 | 0.396 | 2,526,094 |
| from(array) WideVo (22 properties) | 50,000 | 2.631 | 380,070 |
| from(array) deep nesting (4 levels + nested lists) | 20,000 | 3.736 | 267,646 |
| fromMany() 100 rows (batch entry) | 1,000 | 74.504 | 13,422 |
| Loop from() × 100 (batch comparison) | 1,000 | 80.490 | 12,423 |
| from(array) FlatVo (handwritten baseline) | 100,000 | 0.195 | 5,133,805 |
| from(array) FlatVo (naive per-call reflection baseline) | 20,000 | 1.717 | 582,524 |

### 5.3 Runtime to

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo (10 properties) | 100,000 | 0.682 | 1,465,753 |
| to() PartialVo (skips uninitialized properties) | 100,000 | 0.236 | 4,239,376 |
| to() UnionVo (union types) | 100,000 | 0.298 | 3,358,601 |
| to() camelToSnake naming | 100,000 | 0.401 | 2,493,032 |
| to() VoName + VoIgnore | 100,000 | 0.264 | 3,782,333 |
| to() NestedVo | 50,000 | 0.791 | 1,264,501 |
| to() ListVo (100 elements) | 5,000 | 22.624 | 44,201 |
| to() inherited VO | 50,000 | 0.296 | 3,377,527 |
| to() WideVo (22 properties) | 50,000 | 2.020 | 494,996 |
| to() deep nesting (4 levels + nested lists) | 20,000 | 3.212 | 311,320 |
| toMany() 100 rows (batch entry) | 1,000 | 67.032 | 14,918 |
| Loop to() × 100 (batch comparison) | 1,000 | 65.796 | 15,198 |
| toJson() FlatVo (including json_encode) | 50,000 | 1.154 | 866,542 |
| to() FlatVo (handwritten baseline) | 100,000 | 0.100 | 9,960,114 |

**Summary**: from(array) takes 4.28× the time of the handwritten baseline; to() takes 6.80×; from(array) is 2.06× faster than the naive per-call reflection implementation.

## 6. Supplementary data: CLI with OPcache enabled (JIT off)

Run: `php -d opcache.enable_cli=1 benchmarks/benchmark.php`

### 6.1 Collection and scan cache

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| Compile FlatVo (10 properties) | 20,000 | 7.322 | 136,582 |
| Compile CamelVo (5 properties, camelToSnake) | 20,000 | 6.985 | 143,159 |
| Compile NestedVo (4 properties, with nesting) | 20,000 | 3.387 | 295,259 |
| Compile ListVo (VoList) | 20,000 | 2.284 | 437,902 |
| Compile WideVo (22 properties) | 20,000 | 19.064 | 52,455 |
| Compile deep chain (4-level VO) | 10,000 | 12.001 | 83,328 |
| Plan container serialize | 5,000 | 12.266 | 81,523 |
| Plan container deserialize | 5,000 | 46.668 | 21,427 |

(Metrics are the same as the primary data: 15 classes / 70 properties, 21,193 B, 20,584 B)

### 6.2 Runtime from

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo (10 properties) | 100,000 | 0.837 | 1,194,568 |
| from(array) FlatVo (scalar-string input coercion) | 100,000 | 0.875 | 1,142,851 |
| from(JSON) FlatVo (including json_decode) | 50,000 | 1.856 | 538,668 |
| from(array) all fields missing (defaults) | 100,000 | 0.539 | 1,856,216 |
| from(array) explicit null (nullable / non-nullable) | 100,000 | 0.563 | 1,777,282 |
| from(array) union type preserving native types | 100,000 | 0.559 | 1,789,894 |
| from(array) union type fallback cast | 100,000 | 0.547 | 1,827,318 |
| from(array) camelToSnake naming | 100,000 | 0.518 | 1,928,974 |
| from(array) snakeToCamel naming | 100,000 | 0.417 | 2,397,603 |
| from(array) VoName + VoIgnore | 100,000 | 0.338 | 2,962,686 |
| from(array) NestedVo (1 nested + 1 nullable nested) | 50,000 | 1.052 | 950,217 |
| from(array) ListVo (100 elements) | 5,000 | 29.154 | 34,300 |
| from(array) inherited VO (parent + child properties merged) | 50,000 | 0.403 | 2,482,021 |
| from(array) WideVo (22 properties) | 50,000 | 2.610 | 383,089 |
| from(array) deep nesting (4 levels + nested lists) | 20,000 | 3.983 | 251,045 |
| fromMany() 100 rows (batch entry) | 1,000 | 75.115 | 13,312 |
| Loop from() × 100 (batch comparison) | 1,000 | 81.861 | 12,215 |
| from(array) FlatVo (handwritten baseline) | 100,000 | 0.149 | 6,701,751 |
| from(array) FlatVo (naive per-call reflection baseline) | 20,000 | 1.486 | 673,012 |

### 6.3 Runtime to

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo (10 properties) | 100,000 | 0.647 | 1,544,406 |
| to() PartialVo (skips uninitialized properties) | 100,000 | 0.217 | 4,600,062 |
| to() UnionVo (union types) | 100,000 | 0.286 | 3,502,489 |
| to() camelToSnake naming | 100,000 | 0.389 | 2,568,638 |
| to() VoName + VoIgnore | 100,000 | 0.249 | 4,016,515 |
| to() NestedVo | 50,000 | 0.754 | 1,326,816 |
| to() ListVo (100 elements) | 5,000 | 21.761 | 45,954 |
| to() inherited VO | 50,000 | 0.281 | 3,553,620 |
| to() WideVo (22 properties) | 50,000 | 2.013 | 496,751 |
| to() deep nesting (4 levels + nested lists) | 20,000 | 3.057 | 327,162 |
| toMany() 100 rows (batch entry) | 1,000 | 57.019 | 17,538 |
| Loop to() × 100 (batch comparison) | 1,000 | 64.144 | 15,589 |
| toJson() FlatVo (including json_encode) | 50,000 | 1.137 | 879,799 |
| to() FlatVo (handwritten baseline) | 100,000 | 0.095 | 10,527,023 |

**Summary**: from(array) takes 5.61× the time of the handwritten baseline; to() takes 6.82×; from(array) is 1.77× faster than the naive per-call reflection implementation.

## 7. Data Interpretation

1. **Runtime overhead is in the microsecond range**: `from(array)` is about 0.83-0.84 µs/call (about 1.19-1.20 million calls/s per process), `to()` about 0.65-0.68 µs/call (about 1.47-1.55 million/s).
2. **Comparison with the handwritten baseline**: `from` takes about 4.3-5.6× the handwritten time, `to` about 6.8×; the absolute difference is about 0.55-0.69 µs. It is about 1.77-2.06× faster than the naive "reflect on every call" implementation, while additionally providing naming conversion, union types, nesting and list semantics.
3. **Integer kind dispatch and native casts**: `PropertyKind` now uses integer constants, so the runtime switch uses PHP's integer jump table instead of comparing enum instances per case. Naming conversion (0.39-0.53 µs), VoName+VoIgnore (0.33-0.34 µs), inheritance (0.40 µs) and similar paths are all sub-microsecond.
4. **Trade-off of the merged existence lookup**: `??` combines "null check + value retrieval" so the regular field path performs only one hash lookup, clearly benefiting full-field scenarios; extreme payloads dense with missing/null values are slightly slower (0.54-0.63 µs), but real API payloads mostly contain present fields, so the overall benefit is positive.
5. **Wide tables are approximately linear**: WideVo (22 properties, including nesting and lists) `from` 2.61-2.63 µs (about 0.12 µs/property), `to` 2.01-2.02 µs (about 0.09 µs/property).
6. **Multi-level nesting is approximately linear**: the 4-level nesting chain (10 objects, 33 properties, including nested lists) `from` 3.74-3.98 µs (about 0.11-0.12 µs/property), `to` 3.06-3.21 µs. The cost of deeper nesting comes mainly from the number of objects rather than the number of levels.
7. **JSON path**: about 1.86-1.95 µs/call, 2.2-2.3× the array path, dominated by `json_decode`. Pass arrays whenever possible.
8. **Lists are linear per element**: a 100-element list `from` about 29.2-29.5 µs (about 0.29 µs/element), `to` about 21.8-22.6 µs (about 0.22 µs/element).
9. **Batch entry points reduce plan lookups**: `fromMany()` for 100 rows 74.5 µs (OPcache 75.1 µs), about 7-8% faster than looping `from()` (80.5/81.9 µs); `toMany()` for 100 rows 67.0 µs (OPcache 57.0 µs), roughly flat to about 11% faster than looping `to()` (65.8/64.1 µs). The batch APIs perform a single plan lookup per batch; the visible gain depends on how much of the total time is plan lookup.
10. **One-time collection cost**: compilation 2.3-20.1 µs/class; the plan container with 15 classes / 70 properties serializes to 21,193 B (about 303 B/property), deserializes in about 47-49 µs (once per worker), and uses about 20.6 KB resident memory (about 1.37 KB/class). Integer kind values reduce the serialized plan by about 489 B (about 2.3%) versus the enum representation; resident memory is unchanged.
11. **Stability**: repeated runs deviate by about ±5-8% (median statistics, WSL2 environment).

## 8. Capacity Planning Reference

Extrapolating linearly from measured averages (about 1.41 KB serialized per class, about 1.37 KB resident memory per class, about 303 B/property, deserialization about 2.2-2.3 µs/KB):

| VO scale (approx.) | Scan cache | Plan memory per worker | Worker startup deserialization (est.) |
| --- | --- | --- | --- |
| 15 classes / 70 properties (measured) | 21.2 KB | 20 KB | 49 µs |
| 100 classes / 470 properties | ~141 KB | ~137 KB | ~0.31 ms |
| 1000 classes / 4700 properties | ~1.41 MB | ~1.37 MB | ~3.1 ms |

At normal business scale (hundreds of VO classes), both cache and memory are in the hundreds of KB, and the impact on worker startup is sub-millisecond.

## 9. Conclusions and Optimization Advice

- In normal API scenarios (request budgets of tens to hundreds of µs), mapping overhead accounts for <2% and needs no dedicated optimization; wide tables, deep nesting and batch scenarios also stay in the microsecond range
- Optimization priorities:
  1. Pass arrays directly instead of JSON strings
  2. Use `fromMany()` / `toMany()` for batch scenarios, reuse `to()` results, and avoid repeated exports inside loops
  3. Enable `scan_cacheable` in production
- The runtime now dispatches with integer kind constants; keep hot paths free of enum/object comparisons and reflection
- If an extreme hot path requires millions of mappings per second, switch that structure to handwritten mapping; closure / code-generation approaches can further reduce runtime overhead, but you take on generator complexity and scan-cache compatibility costs

## 10. Reproduction

```bash
composer install
composer benchmark

# Supplementary data with OPcache enabled
php -d opcache.enable_cli=1 benchmarks/benchmark.php
```

Note: performance data depends on hardware, PHP version and OPcache configuration; re-measure in the target deployment environment.
