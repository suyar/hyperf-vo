<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoName;

/**
 * Inheritance benchmark: parent properties (including #[VoName]).
 */
#[Vo]
class ParentVo extends AbstractVo
{
    public string $parentField = '';

    #[VoName('renamed_in_parent')]
    public int $parentRenamed = 0;
}
