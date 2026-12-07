<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class NullableVo extends AbstractVo
{
    public ?int $intVal;

    public ?string $stringVal;

    public ?array $arrayVal;
}
