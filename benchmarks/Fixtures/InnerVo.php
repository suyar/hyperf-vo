<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Nested element VO.
 */
#[Vo]
class InnerVo extends AbstractVo
{
    public int $id = 0;

    public string $title = '';
}
