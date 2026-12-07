<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class NestedVo extends AbstractVo
{
    public string $name = '';

    public InnerVo $inner;

    public ?InnerVo $maybeInner = null;
}
