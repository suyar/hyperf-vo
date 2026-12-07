<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * `self` resolves to the declaring class and is mapped as a regular nested Vo.
 */
#[Vo]
class SelfTypeVo extends AbstractVo
{
    public self $bad;
}
