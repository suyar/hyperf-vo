<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Bad;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Tests\Fixtures\InnerVo;

/**
 * Collection must throw because of an object union type.
 */
#[Vo]
class ObjectUnionVo extends AbstractVo
{
    public InnerVo|int $bad;
}
