# lying/vo-mapper

A Hyperf component: an annotation-driven VO / DTO ↔ array / JSON mapper. Execution plans are compiled at collection time, with zero reflection at runtime.

**English** | [中文](docs/zh-cn/README.md)

## Features

- Annotation suite: `#[Vo]` / `#[VoName]` / `#[VoIgnore]` / `#[VoList]`
- Supports scalars, nullable, scalar unions, array, mixed, nested VOs and VO lists
- camelCase ↔ snake_case naming conversion
- Batch mapping: `fromMany()` / `toMany()`
- Compatible with Hyperf's annotation scan cache (`scan_cacheable`)

## Requirements

PHP >= 8.2; Hyperf ~3.2 (hyperf/di, hyperf/contract, hyperf/stringable).

## Quick start

```php
use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class UserOutput extends AbstractVo
{
    public int $id = 0;

    public string $userName = '';
}

$user  = UserOutput::from('{"id":1,"userName":"alice"}');
$array = $user->to();
$json  = $user->toJson();
```

## Documentation

English (default):

- [Documentation index](docs/en/README.md)
- [Usage guide](docs/en/usage.md)
- [Limitations](docs/en/limitations.md)
- [Best practices](docs/en/best-practices.md)
- [Benchmark report](docs/en/benchmarks.md)

中文：

- [文档索引](docs/zh-cn/README.md)
- [使用文档](docs/zh-cn/usage.md)
- [使用限制](docs/zh-cn/limitations.md)
- [最佳实践](docs/zh-cn/best-practices.md)
- [性能测试报告](docs/zh-cn/benchmarks.md)

## Development

```bash
composer install
composer test       # PHPUnit
composer benchmark  # Benchmarks with CLI OPcache enabled
composer cs-fix     # php-cs-fixer (Hyperf coding style)
composer analyse    # PHPStan level 6 (Hyperf configuration)
```

## License

MIT, see [LICENSE](LICENSE).
