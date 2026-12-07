<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Bad;

use Countable;
use Iterator;
use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Collection must throw because of an IntersectionType.
 */
#[Vo]
class IntersectionVo extends AbstractVo
{
    public Countable&Iterator $bad;
}
