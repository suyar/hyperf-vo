<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

use Lying\VoMapper\Annotation\Vo;

#[Vo]
class ChildVo extends PlainParent
{
    public string $childField = 'child-default';
}
