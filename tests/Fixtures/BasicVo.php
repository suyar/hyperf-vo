<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class BasicVo extends AbstractVo
{
    public int $intVal;

    public float $floatVal;

    public string $stringVal;

    public bool $boolVal;

    public array $arrayVal;

    public mixed $mixedVal;
}
