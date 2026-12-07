<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Covers nested objects: one mandatory nested object + one nullable nested object.
 */
#[Vo]
class NestedVo extends AbstractVo
{
    public int $id = 0;

    public string $name = '';

    public InnerVo $inner;

    public ?InnerVo $maybeInner = null;
}
