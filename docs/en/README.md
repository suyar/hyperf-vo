# VoMapper Documentation

**English** | [中文](../zh-cn/README.md)

`lying/vo-mapper` is a Hyperf component: annotate a DTO class with `#[Vo]`, and the component compiles it into an execution plan during Hyperf's annotation collection phase, enabling array / JSON ↔ VO conversion with zero reflection at runtime.

## Documentation index

| Document | Contents |
| --- | --- |
| [usage.md](usage.md) | Installation and registration, quick start, annotation reference, mapping rules, Hyperf integration, troubleshooting |
| [limitations.md](limitations.md) | Usage limits at the class, type, semantics and runtime-environment levels |
| [best-practices.md](best-practices.md) | Best practices for modeling, naming, validation, error handling, performance and testing |
| [benchmarks.md](benchmarks.md) | Benchmark methodology, environment, measured data and interpretation |

## 30-second example

```php
use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class UserOutput extends AbstractVo
{
    public int $id = 0;

    public string $userName = '';
}

$user = UserOutput::from('{"id":1,"userName":"alice"}');

echo $user->id;                          // 1
$array = $user->to();                    // ['id' => 1, 'userName' => 'alice']
$json  = $user->toJson();                // '{"id":1,"userName":"alice"}'
```

## Component verification

```bash
composer test       # PHPUnit (73 tests, 227 assertions)
composer benchmark  # Benchmarks with CLI OPcache enabled; outputs Markdown tables for collection / from / to, including wide tables, deep nesting and batch mapping
```
