# Limitations

**English** | [中文](../zh-cn/limitations.md)

This document lists the boundaries and unsupported scenarios of VoMapper. Type-resolution limits throw at **collection time** (discoverable during deployment or scanning); conversion-semantics limits are handled silently at **runtime** (no exception) and require validation on the business side.

## 1. Class-level Limitations

| Limitation | Description |
| --- | --- |
| Must be annotated with `#[Vo]` | Annotations are not inherited; every concrete class in an inheritance hierarchy must be annotated, otherwise a runtime error "is not annotated by #[Vo]" is thrown |
| Must be instantiable without arguments | No constructor, or all constructor parameters have default values; required constructor parameters cause instantiation to fail |
| Only `public` properties are mapped | `private` / `protected` properties are ignored |
| `public static` properties are ignored | Excluded from the execution plan during collection; `from` / `to` do not read or write them |
| `readonly` properties are not populated by `from` | `from` skips them; `to` outputs initialized public readonly properties by the normal rules. Uninitialized readonly properties stay absent |
| PHP 8.4 asymmetric visibility and get-only hooked properties are not supported | `public private(set)` / `public protected(set)` properties and properties with only a `get` hook are still collected as writable; when `from` writes to one (the payload contains its key, or the property is nullable and a missing key is filled with `null`), it throws a native PHP `Error` (e.g. `Cannot modify private(set) property`) rather than a VoMapper exception. Use `readonly` instead, or exclude the property with `#[VoIgnore]` |
| The class must be within the scan paths | See [usage.md 2.3](usage.md#23-scan-paths-must-check); outside scanning, call `collectClass()` manually |

## 2. Type Limitations

### 2.1 Supported types

`int` / `float` / `string` / `bool` (including nullable), scalar union types (including `null`), `array`, `mixed`, untyped, nested `#[Vo]` objects, `self` / `parent` (resolved to the concrete declaring/parent class), and `#[VoList]` lists.

`self` / `parent` resolve to the class that declares the property and its parent respectively; the resolved class must still be an annotated, collected `#[Vo]`. Recursive `self` types are allowed, but object graphs passed to `to()` must be acyclic (see 3.3).

### 2.2 Unsupported types (collection throws)

| Declaration | Exception |
| --- | --- |
| `iterable` / `object` / `callable` / `true` / `false` | `type "xxx" is not supported` |
| Objects participating in unions (e.g. `InnerVo\|string`; an object member in `DateTime\|null`) | `union only supports scalar types ...` |
| Intersection types (IntersectionType, including intersection members of PHP 8.2 DNF types) | `IntersectionType is not supported` |
| `#[VoList]` on a property that is not `array` / `mixed` / untyped | `with #[VoList] must be declared as array, ?array, mixed or untyped` |

`static` / `void` / `never` cannot be declared as property types and are outside collection scope.

### 2.3 Non-Vo object properties (no collection error, runtime error)

Non-builtin types such as `DateTime`, Enums and custom classes are treated by the compiler as **nested Vo**:

- `from`: source value is an array → runtime error `is not annotated by #[Vo]`; source value is not an array (e.g. a date string) → silently ignored
- `to`: property value is an object → runtime error `is not annotated by #[Vo]`
- `self` / `parent` resolving to a class without `#[Vo]` follow the same rules

Conclusion: do not declare non-`#[Vo]` object-type properties in VOs; convert dates / enums before or after mapping.

## 3. Conversion-semantics Limitations

### 3.1 No validation

VoMapper only performs type conversion, with no business or format validation:

- Invalid values are silently distorted by PHP casting: `'abc'` → `0`, `'12abc'` → `12`, `'0'` → `false`
- There is no concept of "required": a missing field is valid input
- Extra fields are silently ignored; there is no configurable "strict mode" that reports errors
- When validation is needed, use Hyperf Validation; see [best-practices.md](best-practices.md#6-integration-with-validation)

### 3.2 Silent-skip scenarios

| Scenario | Behavior |
| --- | --- |
| Scalar property receives an array / object value | Assignment is skipped; the default or uninitialized state is kept |
| Non-nullable property receives an explicit null | Assignment is skipped; the default or uninitialized state is kept |
| `#[Vo]` nested property receives a non-array value | Assignment is skipped |
| `#[VoList]` source value is not a pure list | Skipped entirely; the default is kept |
| `#[VoList]` element is not an array | That element is skipped |

### 3.3 No extension hooks

- No custom converters, getters / setters or serialization hooks; the only key-level customization is `#[VoName]`
- No circular-reference detection: `to()` on a self-referencing object graph (including `self`-typed properties) recurses until stack overflow; VO object graphs should remain tree-shaped
- No constructor injection, lazy loading, ORM associations or similar capabilities

## 4. Naming Limitations

| Limitation | Description |
| --- | --- |
| The two naming switches are mutually exclusive | When `snakeToCamel` and `camelToSnake` are both `true`, only `camelToSnake` takes effect, without an error |
| One strategy per class | A class can choose only one overall strategy; handle individual keys with `#[VoName]` |
| `#[VoName]` applies in both directions | You cannot change only `from` or only `to` |
| Key collisions are not detected | Multiple properties mapping to the same key: on `from` the same source value is assigned to each property; on `to` the later-visited property overwrites earlier ones, with no warning |

## 5. List Limitations

- The source value must be a pure list (keys `0..n-1` consecutive); sparse arrays and associative arrays are ignored entirely
- Element type is fixed by `#[VoList]`; `from` constructs by the declared class without element-level polymorphism
- On `to`, elements are exported by their actual object class (subclasses are supported), but the actual class must be annotated with `#[Vo]` and already collected

## 6. Runtime-environment Limitations

| Limitation | Description |
| --- | --- |
| Depends on annotation collection | Scanning or manual `collectClass()` must complete first; runtime only reads plans |
| Scan-path coverage | VO directories must be within `annotations.scan.paths`; otherwise the first runtime mapping exposes the error |
| Per-worker memory | Plans reside in every worker process (measured at about 1.4 KB/class) and are not shared across processes; the magnitude is tiny and needs no attention in normal projects |
| Scan cache grows with VOs | Serialization is about 314 B/property; hundreds of VO classes amount to roughly hundreds of KB |
| File changes trigger incremental rescans | In development mode (with `scan_cacheable` off), modifying a VO file triggers a scan and affects latency of that request |
| No container dependency | The component itself can run outside a Hyperf application, but collection must be triggered manually as described in [usage.md section 8](usage.md#8-using-outside-a-hyperf-context-scripts--unit-tests) |

## 7. Capability Boundaries (what it does not do)

- Does not generate or validate business rules
- Does not automatically convert `DateTime` / Enum / collection objects
- Does not support serialization-policy customization (date formats, decimal precision, etc.)
- Does not support JSON Schema / OpenAPI generation
- Does not act as a mapping layer for ORM entities or association models
