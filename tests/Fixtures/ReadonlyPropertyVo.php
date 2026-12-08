<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class ReadonlyPropertyVo extends AbstractVo
{
    public int $value = 0;

    public readonly int $immutable;

    public function __construct()
    {
        $this->immutable = 7;
    }
}
