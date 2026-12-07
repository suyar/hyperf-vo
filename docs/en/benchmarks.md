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
| Serialized plan container size | 21,056 B |
| Resident plan memory | 20,584 B |

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| Compile FlatVo (10 properties) | 20,000 | 6.884 | 145,273 |
| Compile CamelVo (5 properties, camelToSnake) | 20,000 | 6.532 | 153,094 |
| Compile NestedVo (4 properties, with nesting) | 20,000 | 3.152 | 317,234 |
| Compile ListVo (VoList) | 20,000 | 2.210 | 452,416 |
| Compile WideVo (22 properties) | 20,000 | 18.466 | 54,153 |
| Compile deep chain (4-level VO) | 10,000 | 11.567 | 86,449 |
| Plan container serialize | 5,000 | 11.525 | 86,767 |
| Plan container deserialize | 5,000 | 48.920 | 20,441 |

### 5.2 Runtime from

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo (10 properties) | 100,000 | 0.851 | 1,174,780 |
| from(array) FlatVo (scalar-string input coercion) | 100,000 | 0.926 | 1,080,473 |
| from(JSON) FlatVo (including json_decode) | 50,000 | 1.896 | 527,498 |
| from(array) all fields missing (defaults) | 100,000 | 0.571 | 1,750,890 |
| from(array) explicit null (nullable / non-nullable) | 100,000 | 0.636 | 1,572,155 |
| from(array) union type preserving native types | 100,000 | 0.554 | 1,806,546 |
| from(array) union type fallback cast | 100,000 | 0.550 | 1,817,659 |
| from(array) camelToSnake naming | 100,000 | 0.542 | 1,845,111 |
| from(array) snakeToCamel naming | 100,000 | 0.401 | 2,492,532 |
| from(array) VoName + VoIgnore | 100,000 | 0.337 | 2,964,358 |
| from(array) NestedVo (1 nested + 1 nullable nested) | 50,000 | 1.005 | 995,058 |
| from(array) ListVo (100 elements) | 5,000 | 29.855 | 33,494 |
| from(array) inherited VO (parent + child properties merged) | 50,000 | 0.399 | 2,508,191 |
| from(array) WideVo (22 properties) | 50,000 | 2.723 | 367,220 |
| from(array) deep nesting (4 levels + nested lists) | 20,000 | 3.815 | 262,155 |
| fromMany() 100 rows (batch entry) | 1,000 | 76.434 | 13,083 |
| Loop from() × 100 (batch comparison) | 1,000 | 81.043 | 12,339 |
| from(array) FlatVo (handwritten baseline) | 100,000 | 0.193 | 5,178,446 |
| from(array) FlatVo (naive per-call reflection baseline) | 20,000 | 1.700 | 588,220 |

### 5.3 Runtime to

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo (10 properties) | 100,000 | 0.664 | 1,506,357 |
| to() PartialVo (skips uninitialized properties) | 100,000 | 0.231 | 4,327,301 |
| to() UnionVo (union types) | 100,000 | 0.298 | 3,351,547 |
| to() camelToSnake naming | 100,000 | 0.393 | 2,544,058 |
| to() VoName + VoIgnore | 100,000 | 0.255 | 3,921,439 |
| to() NestedVo | 50,000 | 0.807 | 1,239,682 |
| to() ListVo (100 elements) | 5,000 | 22.631 | 44,186 |
| to() inherited VO | 50,000 | 0.289 | 3,465,546 |
| to() WideVo (22 properties) | 50,000 | 2.096 | 477,155 |
| to() deep nesting (4 levels + nested lists) | 20,000 | 3.199 | 312,613 |
| toMany() 100 rows (batch entry) | 1,000 | 58.230 | 17,173 |
| Loop to() × 100 (batch comparison) | 1,000 | 64.923 | 15,402 |
| toJson() FlatVo (including json_encode) | 50,000 | 1.127 | 887,418 |
| to() FlatVo (handwritten baseline) | 100,000 | 0.101 | 9,940,199 |

**Summary**: from(array) takes 4.41× the time of the handwritten baseline; to() takes 6.60×; from(array) is 2.00× faster than the naive per-call reflection implementation.

## 6. Supplementary data: CLI with OPcache enabled (JIT off)

Run: `php -d opcache.enable_cli=1 benchmarks/benchmark.php`

### 6.1 Collection and scan cache

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| Compile FlatVo (10 properties) | 20,000 | 6.574 | 152,123 |
| Compile CamelVo (5 properties, camelToSnake) | 20,000 | 6.507 | 153,673 |
| Compile NestedVo (4 properties, with nesting) | 20,000 | 3.108 | 321,719 |
| Compile ListVo (VoList) | 20,000 | 2.120 | 471,627 |
| Compile WideVo (22 properties) | 20,000 | 18.453 | 54,191 |
| Compile deep chain (4-level VO) | 10,000 | 10.989 | 91,000 |
| Plan container serialize | 5,000 | 11.484 | 87,080 |
| Plan container deserialize | 5,000 | 46.165 | 21,661 |

(Metrics are the same as the primary data: 15 classes / 70 properties, 21,056 B, 20,584 B)

### 6.2 Runtime from

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo (10 properties) | 100,000 | 0.831 | 1,203,592 |
| from(array) FlatVo (scalar-string input coercion) | 100,000 | 0.874 | 1,143,872 |
| from(JSON) FlatVo (including json_decode) | 50,000 | 1.854 | 539,348 |
| from(array) all fields missing (defaults) | 100,000 | 0.525 | 1,903,652 |
| from(array) explicit null (nullable / non-nullable) | 100,000 | 0.551 | 1,815,089 |
| from(array) union type preserving native types | 100,000 | 0.539 | 1,855,241 |
| from(array) union type fallback cast | 100,000 | 0.539 | 1,854,301 |
| from(array) camelToSnake naming | 100,000 | 0.530 | 1,885,442 |
| from(array) snakeToCamel naming | 100,000 | 0.398 | 2,511,968 |
| from(array) VoName + VoIgnore | 100,000 | 0.329 | 3,042,490 |
| from(array) NestedVo (1 nested + 1 nullable nested) | 50,000 | 1.018 | 982,350 |
| from(array) ListVo (100 elements) | 5,000 | 28.346 | 35,278 |
| from(array) inherited VO (parent + child properties merged) | 50,000 | 0.385 | 2,600,303 |
| from(array) WideVo (22 properties) | 50,000 | 2.613 | 382,656 |
| from(array) deep nesting (4 levels + nested lists) | 20,000 | 3.999 | 250,066 |
| fromMany() 100 rows (batch entry) | 1,000 | 75.975 | 13,162 |
| Loop from() × 100 (batch comparison) | 1,000 | 81.975 | 12,198 |
| from(array) FlatVo (handwritten baseline) | 100,000 | 0.150 | 6,658,212 |
| from(array) FlatVo (naive per-call reflection baseline) | 20,000 | 1.521 | 657,282 |

### 6.3 Runtime to

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo (10 properties) | 100,000 | 0.643 | 1,554,646 |
| to() PartialVo (skips uninitialized properties) | 100,000 | 0.222 | 4,498,452 |
| to() UnionVo (union types) | 100,000 | 0.286 | 3,500,676 |
| to() camelToSnake naming | 100,000 | 0.393 | 2,546,052 |
| to() VoName + VoIgnore | 100,000 | 0.248 | 4,028,727 |
| to() NestedVo | 50,000 | 0.764 | 1,308,265 |
| to() ListVo (100 elements) | 5,000 | 21.834 | 45,799 |
| to() inherited VO | 50,000 | 0.288 | 3,477,487 |
| to() WideVo (22 properties) | 50,000 | 2.009 | 497,678 |
| to() deep nesting (4 levels + nested lists) | 20,000 | 3.015 | 331,623 |
| toMany() 100 rows (batch entry) | 1,000 | 58.064 | 17,222 |
| Loop to() × 100 (batch comparison) | 1,000 | 64.522 | 15,498 |
| toJson() FlatVo (including json_encode) | 50,000 | 1.162 | 860,622 |
| to() FlatVo (handwritten baseline) | 100,000 | 0.094 | 10,642,671 |

**Summary**: from(array) takes 5.53× the time of the handwritten baseline; to() takes 6.85×; from(array) is 1.83× faster than the naive per-call reflection implementation.

## 7. Data Interpretation

1. **Runtime overhead is in the microsecond range**: `from(array)` is about 0.83-0.85 µs/call (about 1.17-1.20 million calls/s per process), `to()` about 0.64-0.66 µs/call (about 1.51-1.56 million/s).
2. **Comparison with the handwritten baseline**: `from` takes about 4.4-5.5× the handwritten time, `to` about 6.6-6.9×; the absolute difference is about 0.55-0.68 µs. It is about 1.83-2.00× faster than the naive "reflect on every call" implementation, while additionally providing naming conversion, union types, nesting and list semantics.
3. **Integer kind and scalar dispatch with native casts**: `PropertyKind` and `ScalarType` now use integer constants, so runtime switches and union checks avoid enum instance comparisons; naming conversion (0.39-0.54 µs), VoName+VoIgnore (0.33-0.34 µs), inheritance (0.39-0.40 µs) and similar paths are all sub-microsecond.
4. **Trade-off of the merged existence lookup**: `??` combines "null check + value retrieval" so the regular field path performs only one hash lookup, clearly benefiting full-field scenarios; extreme payloads dense with missing/null values are slightly slower (0.53-0.64 µs), but real API payloads mostly contain present fields, so the overall benefit is positive.
5. **Wide tables are approximately linear**: WideVo (22 properties, including nesting and lists) `from` 2.61-2.72 µs (about 0.12 µs/property), `to` 2.01-2.10 µs (about 0.09 µs/property).
6. **Multi-level nesting is approximately linear**: the 4-level nesting chain (10 objects, 33 properties, including nested lists) `from` 3.82-4.00 µs (about 0.12 µs/property), `to` 3.02-3.20 µs. The cost of deeper nesting comes mainly from the number of objects rather than the number of levels.
7. **JSON path**: about 1.85-1.90 µs/call, 2.2-2.3× the array path, dominated by `json_decode`. Pass arrays whenever possible.
8. **Lists are linear per element**: a 100-element list `from` about 28.3-29.9 µs (about 0.28-0.30 µs/element), `to` about 21.8-22.6 µs (about 0.22 µs/element).
9. **Batch entry points reduce plan lookups**: `fromMany()` for 100 rows 76.0-76.4 µs, about 7% faster than looping `from()` (81.0-82.0 µs); `toMany()` for 100 rows 58.1 µs, about 10% faster than looping `to()` (64.5-64.9 µs). The batch APIs perform a single plan lookup per batch; the visible gain depends on how much of the total time is plan lookup.
10. **One-time collection cost**: compilation 2.1-18.5 µs/class; the plan container with 15 classes / 70 properties serializes to 21,056 B (about 301 B/property), deserializes in about 46-49 µs (once per worker), and uses about 20.6 KB resident memory (about 1.37 KB/class). Integer kind and scalar type values reduce the serialized plan by about 626 B (about 2.9%) versus the enum representation; resident memory is unchanged.
11. **Stability**: repeated runs deviate by about ±5-8% (median statistics, WSL2 environment).

## 8. Capacity Planning Reference

Extrapolating linearly from measured averages (about 1.40 KB serialized per class, about 1.37 KB resident memory per class, about 301 B/property, deserialization about 2.2-2.3 µs/KB):

| VO scale (approx.) | Scan cache | Plan memory per worker | Worker startup deserialization (est.) |
| --- | --- | --- | --- |
| 15 classes / 70 properties (measured) | 21.1 KB | 20 KB | 49 µs |
| 100 classes / 470 properties | ~140 KB | ~137 KB | ~0.31 ms |
| 1000 classes / 4700 properties | ~1.40 MB | ~1.37 MB | ~3.1 ms |

At normal business scale (hundreds of VO classes), both cache and memory are in the hundreds of KB, and the impact on worker startup is sub-millisecond.

## 9. Conclusions and Optimization Advice

- In normal API scenarios (request budgets of tens to hundreds of µs), mapping overhead accounts for <2% and needs no dedicated optimization; wide tables, deep nesting and batch scenarios also stay in the microsecond range
- Optimization priorities:
  1. Pass arrays directly instead of JSON strings
  2. Use `fromMany()` / `toMany()` for batch scenarios, reuse `to()` results, and avoid repeated exports inside loops
  3. Enable `scan_cacheable` in production
- Runtime kind and scalar dispatch use integer constants; keep hot paths free of enum/object comparisons and reflection
- If an extreme hot path requires millions of mappings per second, switch that structure to handwritten mapping; closure / code-generation approaches can further reduce runtime overhead, but you take on generator complexity and scan-cache compatibility costs

## 10. Reproduction

```bash
composer install
composer benchmark

# Supplementary data with OPcache enabled
php -d opcache.enable_cli=1 benchmarks/benchmark.php
```

Note: performance data depends on hardware, PHP version and OPcache configuration; re-measure in the target deployment environment.
