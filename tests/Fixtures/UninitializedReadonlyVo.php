<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class UninitializedReadonlyVo extends AbstractVo
{
    public int $value = 0;

    // @phpstan-ignore property.uninitializedReadonly
    public readonly int $immutable;
}
