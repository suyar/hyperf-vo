<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class ReadonlyStaticParentVo extends AbstractVo
{
    public static int $counter = 10;

    public readonly int $parentReadonly;

    public function __construct()
    {
        $this->parentReadonly = 5;
    }
}
