<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Bad;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoList;
use Lying\VoMapper\Tests\Fixtures\InnerVo;

/**
 * Collection must throw because #[VoList] is applied to a property whose type is not array.
 */
#[Vo]
class VoListWrongTypeVo extends AbstractVo
{
    #[VoList(InnerVo::class)]
    public string $bad = '';
}
