# Best Practices

**English** | [中文](../zh-cn/best-practices.md)

## 1. When to Use VoMapper

| Scenario | Recommendation |
| --- | --- |
| Request / response structures for third-party APIs or business interfaces, with more than 3 fields or nesting | Use VoMapper |
| 3 fields or fewer with no nesting | A plain array or form object is lighter |
| Heavy custom conversion, date formatting or strict validation | Add explicit conversion and Hyperf Validation on top of VoMapper, or evaluate a dedicated serializer |

## 2. Directories and Naming

- Place VOs by source and purpose; example conventions (adjust to the project's actual architecture):
  - Third-party API request / response: `app/Core/Utils/<Vendor>/` or `modules/Core/Utils/<Vendor>/`
  - Business interface input / output: `app/Dto/<Domain>/` or `modules/Api/Dto/<Domain>/`
- End class names with `Input` / `Output` / `Payload` / `Item` / `Response` to express direction
- One class per file; the namespace matches the directory

## 3. Property Design

- **Give properties explicit defaults**: this makes `to()` output complete and stable; a typed property without a default "disappears" from output when the source is missing
- **Use nullable + a null default for optional fields**: directly expresses "the API allows absence"
- **Give required fields sensible defaults** (`0` / `''`), or accept "uninitialized = absent from output"
- **Avoid `mixed` / untyped** unless the value is genuinely an arbitrary JSON fragment
- **Avoid declaring `DateTime` / Enum / non-Vo object properties** (see [limitations.md](limitations.md#23-non-vo-object-properties-no-collection-error-runtime-error))
- **Avoid `public static` properties**: they are ignored entirely. Use `readonly` properties only for constructor-populated values: `from` skips them, while `to` still exports initialized values.
- **Prefer specific types**: `public int $status = 0;` over `int|string`, reducing runtime union branches

## 4. Naming Strategy

- Choose the strategy based on the API contract:
  - API keys are snake_case → `#[Vo(camelToSnake: true)]`
  - API keys are camelCase while properties are snake_case → `#[Vo(snakeToCamel: true)]`
- Use only one strategy per class; handle individual exceptions with `#[VoName]`:
  ```php
  #[VoName('amount')]     // Contract key amount differs from property totalAmount
  public string $totalAmount = '0.00';
  ```
- Keep the same contract style across DTOs of the same API for easier cross-class reading and review

## 5. Modeling Nested Objects and Lists

- Model nested structures as separate VO classes and reuse them; always declare list elements explicitly with `#[VoList(Xxx::class)]`
- Keep nesting to at most 3 levels; trim deeper response structures in the service layer before mapping
- List element classes must also be annotated with `#[Vo]` and be within scan paths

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

## 6. Integration with Validation

VoMapper does no validation; validate at the boundary. The recommended flow is "validate the raw array first, then map":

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

You can also call `from()` first and then apply cross-field business rules to VO fields (e.g. total amount checks).

## 7. Error Handling

- `from(string)` throws `RuntimeException` for invalid JSON or a non-array root; **invalid field values do not throw**—they are implicitly converted, so a validation layer is mandatory
- Treat "is not annotated by #[Vo]" as a programming / deployment error: add `from` / `to` smoke tests for all business VOs
- For third-party responses, check the business envelope (code / msg / signature, etc.) first, and map the data body only after confirming success

## 8. Performance Practices

- Enable `scan_cacheable` in production; the scan cache is generated with each deployment, avoiding a rescan when each worker starts
- Include VO directories in scan paths to prevent "deployment succeeds, first call fails"
- When you already have an array, pass it directly; do not `json_encode` and then call `from(string)` (the JSON path takes about twice as long as the array path)
- Cache `to()` results when the same VO is output multiple times; do not call it repeatedly inside loops
- Use `fromMany()` / `toMany()` for multi-row batches instead of calling `from()` / `to()` in a loop (plan lookup happens once; measured about 4-9% faster)
- Scale reference (see [benchmarks.md](benchmarks.md)): about 0.95-1.1 µs per call for 10 properties, about 2.2-3.2 µs for a 22-property wide table, about 3.3-4.9 µs for 4-level nesting, and about 0.23-0.32 µs per element for lists; plan memory is about 1.37 KB/class, and the scan cache is about 314 B/property
- For extreme hot paths above hundreds of thousands of mappings per second on a single endpoint, consider handwritten structures; for normal API scenarios this overhead is negligible

## 9. Testing Practices

- Unit tests use fixtures + manual collection (see the `collect()` helper in `tests/VoMapperTest.php`)
- Coverage points: scalar casting, optional / missing / extra fields, naming strategies, nesting, invalid list input
- When changing component logic, update test cases under `tests/` and rerun `composer benchmark` to refresh data when needed

## 10. Evolution and Compatibility

- **Adding fields**: old data lacks the field → the default is kept, naturally backward compatible
- **Renaming fields**: fix the contract key with `#[VoName]`, while the PHP property name can evolve freely
- **Removing fields**: first confirm that no downstream consumer depends on the `to()` output key
- **Annotations are not inherited**: every concrete class in a VO hierarchy must be annotated with `#[Vo]`

## 11. Security Notes

- Limit request body size for untrusted JSON; `json_decode` defaults to a maximum depth of 512, which can be lowered as needed
- Do not dump VOs containing sensitive fields wholesale; exclude internal fields with `#[VoIgnore]` or explicitly select fields for output
- `to()` outputs only initialized properties, but **do not treat it as a field-whitelist security control**—project outputs as needed
