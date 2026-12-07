<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Covers the path where to() skips uninitialized properties.
 */
#[Vo]
class PartialVo extends AbstractVo
{
    public int $mandatoryId;

    public string $label = 'default';
}
