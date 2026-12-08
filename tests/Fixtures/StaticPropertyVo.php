<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class StaticPropertyVo extends AbstractVo
{
    public int $value = 0;

    public static int $counter = 10;
}
