<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Bad;

use Countable;
use Iterator;
use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Collection must throw for DNF types (PHP 8.2): a union member cannot be an intersection.
 */
#[Vo]
class DnfTypeVo extends AbstractVo
{
    public null|(Countable&Iterator) $bad = null;
}
