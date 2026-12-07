<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Bad;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Collection must throw because of the unsupported builtin type iterable.
 */
#[Vo]
class UnsupportedTypeVo extends AbstractVo
{
    public iterable $bad;
}
