<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Deep;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Deep nesting chain level 2: nests level 3 (mandatory + nullable).
 */
#[Vo]
class DeepLevel2Vo extends AbstractVo
{
    public string $code = '';

    public DeepLevel3Vo $node;

    public ?DeepLevel3Vo $maybeNode = null;
}
