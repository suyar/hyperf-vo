<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Covers readonly exclusion from the from plan and readonly export in to().
 */
#[Vo]
class ReadonlyVo extends AbstractVo
{
    public int $id = 0;

    public readonly int $immutable;

    public function __construct()
    {
        $this->immutable = 7;
    }
}
