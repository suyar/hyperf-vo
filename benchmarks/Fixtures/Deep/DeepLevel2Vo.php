<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures\Deep;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Deep nesting benchmark level 2.
 */
#[Vo]
class DeepLevel2Vo extends AbstractVo
{
    public string $code = '';

    public DeepLevel3Vo $node;

    public ?DeepLevel3Vo $maybeNode = null;
}
