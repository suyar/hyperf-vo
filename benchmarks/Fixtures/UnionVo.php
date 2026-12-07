<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Covers scalar union types: native type preservation and fallback casting.
 */
#[Vo]
class UnionVo extends AbstractVo
{
    public int|string $idOrCode = 0;

    public null|float|int $score = 0;

    public string $note = '';
}
