<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

use Lying\VoMapper\Annotation\Vo;

#[Vo]
class InheritedReadonlyStaticVo extends ReadonlyStaticParentVo
{
    public int $value = 0;
}
