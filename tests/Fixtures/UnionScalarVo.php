<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class UnionScalarVo extends AbstractVo
{
    public int|string $idOrCode;

    public null|float|int $score;
}
