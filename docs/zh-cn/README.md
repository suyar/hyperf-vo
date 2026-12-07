# VoMapper 文档

[English](../en/README.md) | **中文**

`lying/vo-mapper` 是一个 Hyperf 组件：为 DTO 类标注 `#[Vo]` 后，组件在 Hyperf 注解收集期把类编译为执行计划，运行期零反射完成「数组 / JSON ↔ VO 对象」互转。

## 文档目录

| 文档 | 内容 |
| --- | --- |
| [usage.md](usage.md) | 安装与注册、快速开始、注解参考、映射规则、Hyperf 集成、错误排查 |
| [limitations.md](limitations.md) | 类、类型、语义、运行环境各层面的使用限制 |
| [best-practices.md](best-practices.md) | 建模、命名、校验、错误处理、性能与测试最佳实践 |
| [benchmarks.md](benchmarks.md) | 性能测试方法、环境、实测数据与解读 |

## 30 秒示例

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

## 组件自身验证

```bash
composer test       # PHPUnit（66 个用例、202 个断言）
composer benchmark  # 性能基准（启用 CLI OPcache），输出 Markdown 数据表（收集期 / from / to 全场景，含宽表、深嵌套与批量映射）
```
