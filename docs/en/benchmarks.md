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
| Serialized plan container size | 21,682 B |
| Resident plan memory | 20,584 B |

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| Compile FlatVo (10 properties) | 20,000 | 7.587 | 131,796 |
| Compile CamelVo (5 properties, camelToSnake) | 20,000 | 6.758 | 147,967 |
| Compile NestedVo (4 properties, with nesting) | 20,000 | 3.425 | 291,958 |
| Compile ListVo (VoList) | 20,000 | 2.288 | 437,107 |
| Compile WideVo (22 properties) | 20,000 | 19.745 | 50,646 |
| Compile deep chain (4-level VO) | 10,000 | 12.100 | 82,641 |
| Plan container serialize | 5,000 | 12.290 | 81,366 |
| Plan container deserialize | 5,000 | 46.596 | 21,460 |

### 5.2 Runtime from

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo (10 properties) | 100,000 | 1.022 | 978,926 |
| from(array) FlatVo (scalar-string input coercion) | 100,000 | 1.103 | 906,873 |
| from(JSON) FlatVo (including json_decode) | 50,000 | 2.016 | 495,982 |
| from(array) all fields missing (defaults) | 100,000 | 0.551 | 1,816,315 |
| from(array) explicit null (nullable / non-nullable) | 100,000 | 0.625 | 1,600,236 |
| from(array) union type preserving native types | 100,000 | 0.651 | 1,535,960 |
| from(array) union type fallback cast | 100,000 | 0.613 | 1,630,523 |
| from(array) camelToSnake naming | 100,000 | 0.579 | 1,727,150 |
| from(array) snakeToCamel naming | 100,000 | 0.420 | 2,378,242 |
| from(array) VoName + VoIgnore | 100,000 | 0.375 | 2,666,668 |
| from(array) NestedVo (1 nested + 1 nullable nested) | 50,000 | 1.182 | 845,814 |
| from(array) ListVo (100 elements) | 5,000 | 32.353 | 30,909 |
| from(array) inherited VO (parent + child properties merged) | 50,000 | 0.479 | 2,086,449 |
| from(array) WideVo (22 properties) | 50,000 | 3.252 | 307,516 |
| from(array) deep nesting (4 levels + nested lists) | 20,000 | 5.161 | 193,759 |
| fromMany() 100 rows (batch entry) | 1,000 | 97.078 | 10,300 |
| Loop from() × 100 (batch comparison) | 1,000 | 100.601 | 9,940 |
| from(array) FlatVo (handwritten baseline) | 100,000 | 0.190 | 5,255,911 |
| from(array) FlatVo (naive per-call reflection baseline) | 20,000 | 1.730 | 578,085 |

### 5.3 Runtime to

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo (10 properties) | 100,000 | 0.745 | 1,341,952 |
| to() PartialVo (skips uninitialized properties) | 100,000 | 0.231 | 4,336,617 |
| to() UnionVo (union types) | 100,000 | 0.312 | 3,205,599 |
| to() camelToSnake naming | 100,000 | 0.418 | 2,390,986 |
| to() VoName + VoIgnore | 100,000 | 0.269 | 3,710,812 |
| to() NestedVo | 50,000 | 0.880 | 1,136,858 |
| to() ListVo (100 elements) | 5,000 | 23.672 | 42,243 |
| to() inherited VO | 50,000 | 0.317 | 3,149,671 |
| to() WideVo (22 properties) | 50,000 | 2.266 | 441,294 |
| to() deep nesting (4 levels + nested lists) | 20,000 | 3.595 | 278,149 |
| toMany() 100 rows (batch entry) | 1,000 | 70.604 | 14,163 |
| Loop to() × 100 (batch comparison) | 1,000 | 73.338 | 13,635 |
| toJson() FlatVo (including json_encode) | 50,000 | 1.209 | 827,444 |
| to() FlatVo (handwritten baseline) | 100,000 | 0.100 | 9,965,867 |

**Summary**: from(array) takes 5.37× the time of the handwritten baseline; to() takes 7.43×; from(array) is 1.69× faster than the naive per-call reflection implementation.

## 6. Supplementary data: CLI with OPcache enabled (JIT off)

Run: `php -d opcache.enable_cli=1 benchmarks/benchmark.php`

### 6.1 Collection and scan cache

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| Compile FlatVo (10 properties) | 20,000 | 7.404 | 135,064 |
| Compile CamelVo (5 properties, camelToSnake) | 20,000 | 6.915 | 144,621 |
| Compile NestedVo (4 properties, with nesting) | 20,000 | 3.389 | 295,054 |
| Compile ListVo (VoList) | 20,000 | 2.272 | 440,073 |
| Compile WideVo (22 properties) | 20,000 | 19.294 | 51,829 |
| Compile deep chain (4-level VO) | 10,000 | 11.992 | 83,392 |
| Plan container serialize | 5,000 | 13.019 | 76,808 |
| Plan container deserialize | 5,000 | 47.381 | 21,105 |

(Metrics are the same as the primary data: 15 classes / 70 properties, 21,682 B, 20,584 B)

### 6.2 Runtime from

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| from(array) FlatVo (10 properties) | 100,000 | 0.953 | 1,049,752 |
| from(array) FlatVo (scalar-string input coercion) | 100,000 | 0.990 | 1,009,944 |
| from(JSON) FlatVo (including json_decode) | 50,000 | 1.979 | 505,323 |
| from(array) all fields missing (defaults) | 100,000 | 0.548 | 1,824,262 |
| from(array) explicit null (nullable / non-nullable) | 100,000 | 0.578 | 1,729,381 |
| from(array) union type preserving native types | 100,000 | 0.631 | 1,584,024 |
| from(array) union type fallback cast | 100,000 | 0.612 | 1,633,384 |
| from(array) camelToSnake naming | 100,000 | 0.551 | 1,816,296 |
| from(array) snakeToCamel naming | 100,000 | 0.401 | 2,495,210 |
| from(array) VoName + VoIgnore | 100,000 | 0.341 | 2,930,072 |
| from(array) NestedVo (1 nested + 1 nullable nested) | 50,000 | 1.079 | 926,410 |
| from(array) ListVo (100 elements) | 5,000 | 30.514 | 32,771 |
| from(array) inherited VO (parent + child properties merged) | 50,000 | 0.407 | 2,454,253 |
| from(array) WideVo (22 properties) | 50,000 | 2.989 | 334,536 |
| from(array) deep nesting (4 levels + nested lists) | 20,000 | 4.480 | 223,197 |
| fromMany() 100 rows (batch entry) | 1,000 | 85.690 | 11,669 |
| Loop from() × 100 (batch comparison) | 1,000 | 94.085 | 10,628 |
| from(array) FlatVo (handwritten baseline) | 100,000 | 0.150 | 6,660,653 |
| from(array) FlatVo (naive per-call reflection baseline) | 20,000 | 1.527 | 654,952 |

### 6.3 Runtime to

| Scenario | Iterations | Median time (µs/op) | Throughput (ops/s) |
| --- | --- | --- | --- |
| to() FlatVo (10 properties) | 100,000 | 0.720 | 1,388,101 |
| to() PartialVo (skips uninitialized properties) | 100,000 | 0.231 | 4,326,167 |
| to() UnionVo (union types) | 100,000 | 0.296 | 3,375,181 |
| to() camelToSnake naming | 100,000 | 0.432 | 2,316,873 |
| to() VoName + VoIgnore | 100,000 | 0.267 | 3,752,259 |
| to() NestedVo | 50,000 | 0.834 | 1,198,655 |
| to() ListVo (100 elements) | 5,000 | 22.516 | 44,412 |
| to() inherited VO | 50,000 | 0.302 | 3,305,896 |
| to() WideVo (22 properties) | 50,000 | 2.235 | 447,383 |
| to() deep nesting (4 levels + nested lists) | 20,000 | 3.317 | 301,450 |
| toMany() 100 rows (batch entry) | 1,000 | 63.613 | 15,719 |
| Loop to() × 100 (batch comparison) | 1,000 | 69.431 | 14,402 |
| toJson() FlatVo (including json_encode) | 50,000 | 1.184 | 844,360 |
| to() FlatVo (handwritten baseline) | 100,000 | 0.091 | 10,947,849 |

**Summary**: from(array) takes 6.34× the time of the handwritten baseline; to() takes 7.89×; from(array) is 1.60× faster than the naive per-call reflection implementation.

## 7. Data Interpretation

1. **Runtime overhead is in the microsecond range**: `from(array)` is about 0.95-1.02 µs/call (0.98-1.05 million calls/s per process), `to()` about 0.72-0.75 µs/call (1.34-1.39 million/s).
2. **Comparison with the handwritten baseline**: `from` takes about 5.4-6.3× the handwritten time, `to` about 7.4-7.9×; the absolute difference is about 0.6-0.8 µs. It is about 1.60-1.69× faster than the naive "reflect on every call" implementation, while additionally providing naming conversion, union types, nesting and list semantics.
3. **Direct native casts for single scalars**: the single-scalar path no longer goes through enum method calls; naming conversion (0.40-0.58 µs), VoName+VoIgnore (0.34-0.38 µs), inheritance (0.41-0.48 µs) and similar paths are all sub-microsecond.
4. **Trade-off of the merged existence lookup**: `??` combines "null check + value retrieval" so the regular field path performs only one hash lookup, clearly benefiting full-field scenarios; extreme payloads dense with missing/null values are slightly slower (0.55-0.63 µs), but real API payloads mostly contain present fields, so the overall benefit is positive.
5. **Wide tables are approximately linear**: WideVo (22 properties, including nesting and lists) `from` 2.99-3.25 µs (about 0.14-0.15 µs/property), `to` 2.24-2.27 µs (about 0.10 µs/property).
6. **Multi-level nesting is approximately linear**: the 4-level nesting chain (10 objects, 33 properties, including nested lists) `from` 4.5-5.2 µs (about 0.14-0.16 µs/property), `to` 3.3-3.6 µs. The cost of deeper nesting comes mainly from the number of objects rather than the number of levels.
7. **JSON path**: about 2.0 µs/call, 1.9-2.1× the array path, dominated by `json_decode`. Pass arrays whenever possible.
8. **Lists are linear per element**: a 100-element list `from` about 30.5-32.4 µs (about 0.31-0.32 µs/element), `to` about 22.5-23.7 µs (about 0.23 µs/element).
9. **Batch entry points are faster**: `fromMany()` for 100 rows 97.1 µs (OPcache 85.7 µs), about 3.5-8.9% faster than looping `from()`; `toMany()` for 100 rows 70.6 µs (OPcache 63.6 µs), about 3.7-8.4% faster than looping `to()`. The batch APIs perform a single plan lookup per batch.
10. **One-time collection cost**: compilation 2.3-19.7 µs/class; the plan container with 15 classes / 70 properties serializes to 21,682 B (about 310 B/property), deserializes in about 47 µs (once per worker), and uses about 20.6 KB resident memory (about 1.37 KB/class). After trimming plan fields, cache size and deserialization time decreased by about 10-13% compared with the previous version.
11. **Stability**: repeated runs deviate by about ±5-8% (median statistics, WSL2 environment).

## 8. Capacity Planning Reference

Extrapolating linearly from measured averages (about 1.45 KB serialized per class, about 1.37 KB resident memory per class, about 310 B/property, deserialization about 2.2 µs/KB):

| VO scale (approx.) | Scan cache | Plan memory per worker | Worker startup deserialization (est.) |
| --- | --- | --- | --- |
| 15 classes / 70 properties (measured) | 21.7 KB | 20 KB | 47 µs |
| 100 classes / 470 properties | ~145 KB | ~137 KB | ~0.32 ms |
| 1000 classes / 4700 properties | ~1.45 MB | ~1.37 MB | ~3.2 ms |

At normal business scale (hundreds of VO classes), both cache and memory are in the hundreds of KB, and the impact on worker startup is sub-millisecond.

## 9. Conclusions and Optimization Advice

- In normal API scenarios (request budgets of tens to hundreds of µs), mapping overhead accounts for <2% and needs no dedicated optimization; wide tables, deep nesting and batch scenarios also stay in the microsecond range
- Optimization priorities:
  1. Pass arrays directly instead of JSON strings
  2. Use `fromMany()` / `toMany()` for batch scenarios, reuse `to()` results, and avoid repeated exports inside loops
  3. Enable `scan_cacheable` in production
- If an extreme hot path requires millions of mappings per second, switch that structure to handwritten mapping; closure / code-generation approaches can further reduce runtime overhead, but you take on generator complexity and scan-cache compatibility costs

## 10. Reproduction

```bash
composer install
composer benchmark

# Supplementary data with OPcache enabled
php -d opcache.enable_cli=1 benchmarks/benchmark.php
```

Note: performance data depends on hardware, PHP version and OPcache configuration; re-measure in the target deployment environment.
