# AGENTS.md

Guidance for AI agents working in this repository.

## Project Overview

`lying/vo-mapper` is a Hyperf component that maps `#[Vo]`-annotated DTO classes to and from arrays / JSON. Execution plans are compiled during Hyperf's annotation collection phase; runtime mapping performs no reflection.

- PHP >= 8.2, Hyperf ~3.2 (`hyperf/di`, `hyperf/contract`, `hyperf/stringable`).
- Package type: `library`. `composer.lock` is intentionally ignored and must not be committed.
- Mapping semantics are lenient: missing fields use defaults or become `null` when nullable; unknown keys are ignored.

## Repository Layout

- `src/` — component source.
  - `src/Annotation/` — `#[Vo]`, `#[VoName]`, `#[VoIgnore]`, `#[VoList]`.
  - `src/Compiler/` — collection-time reflection, type resolution and plan compilation.
  - `src/Plan/` — runtime plan objects (`ClassPlan`, `PropertyPlan`, `PropertyKind`, `ScalarType`).
  - `src/VoMapper.php` — runtime entry point and hot path (`hydrate()` / `extract()`).
  - `src/AbstractVo.php` — convenience base class and batch APIs.
  - `src/VoMapperCollector.php` — plan storage; serialized with Hyperf's scan cache.
- `tests/` — PHPUnit tests and fixtures (`VoMapperTest.php`, `Fixtures/`).
- `benchmarks/` — reusable benchmark framework (`Bench.php`, `Scenarios.php`, `Fixtures/`).
- `docs/en/`, `docs/zh-cn/` — mirrored English and Chinese documentation; root `README.md` is English.
- Tooling: `phpunit.xml.dist`, `phpstan.neon.dist`, `.php-cs-fixer.php`.

## Commands

```bash
composer install
composer test       # PHPUnit; uses phpunit.xml.dist (local phpunit.xml is ignored)
composer analyse    # PHPStan level 6 over src, tests and benchmarks
composer cs-fix     # php-cs-fixer, Hyperf coding style
composer benchmark  # outputs Markdown benchmark tables (CLI OPcache enabled)
```

## Architecture Rules

- Collection time: `Vo::collectClass()` → `ClassPlanCompiler` → `PropertyPlanCompiler` / `PropertyTypeResolver` → `VoMapperCollector`.
- Runtime: `VoMapper` only consumes `ClassPlan` / `PropertyPlan`. Do not introduce reflection, naming conversion or type parsing into the hot path.
- Single scalars are dispatched by integer `PropertyKind` constants and cast natively; `ScalarType` and `NamingStrategy` also use integer constants. Avoid enum comparisons, method calls or per-value type inspection in hot paths.
- `PropertyPlan::$nestedPlan` is a lazy runtime cache for nested class plans.
- Batch APIs (`fromMany()` / `toMany()`) resolve plans once per batch; keep this behavior.
- Plan objects must stay serializable (no closures, resources or runtime-only state) for `scan_cacheable` compatibility.

## Mapping Constraints

- `#[Vo]` classes must be instantiable without arguments and all mapped properties must be `public`.
- Annotations are not inherited; every concrete subclass must be annotated with `#[Vo]`.
- Non-builtin types are treated as nested Vo; `self` / `parent` resolve to the concrete declaring/parent class. DNF types and intersections are rejected at collection time; non-`#[Vo]` class types fail at runtime.
- `public static` properties are ignored during collection; `readonly` properties are skipped by `from` and exported by `to` when initialized. Do not reintroduce `final` or `readonly` modifiers in component code.
- `mixed` is always nullable. Scalar-union fallback priority is `int → float → string → bool`.
- `#[VoName('')]` falls back to the class-level naming strategy.
- `to()` outputs only initialized public properties.

## Testing Requirements

- Add or update fixtures under `tests/Fixtures/`; error scenarios belong under `tests/Fixtures/Bad/`.
- Non-Hyperf tests collect fixtures manually via the `collect()` helper in `tests/VoMapperTest.php`.
- Tests target PHP >= 8.2; DNF types are supported natively.
- When test counts change, update both `docs/en/README.md` and `docs/zh-cn/README.md`.

## Code Style

- All comments and PHPDoc are written in English.
- Do not add file header copyright blocks; they were intentionally removed.
- Keep comments minimal and explain non-obvious decisions, not restatements of code.
- Run `composer cs-fix` after edits; formatting is enforced by `.php-cs-fixer.php`.
- `composer analyse` must report zero errors.

## Documentation Requirements

- Keep English (`docs/en/`) and Chinese (`docs/zh-cn/`) versions in sync; both directories mirror the same file set.
- Root `README.md` remains the English default; each doc page keeps an `English | 中文` language switch.
- Preserve relative links and heading anchors; verify tables escape `|` inside inline code as `\|`.
- Benchmark figures must match `composer benchmark` output; update both language versions when hot-path behavior changes.

## Checklist for a New Type or Mapping Feature

1. Update `PropertyKind` / `ScalarType` and `PropertyTypeResolver` as needed.
2. Implement collection-time compilation and runtime handling in `PropertyPlanCompiler` / `VoMapper`.
3. Add positive and negative tests, including fixtures and exact error messages.
4. Update both language documentation (`usage`, `limitations`, `best-practices` as applicable).
5. Add benchmark scenarios/fixtures if the change affects performance.
6. Run `composer test`, `composer analyse`, `composer cs-fix`, and `composer benchmark` when relevant.
