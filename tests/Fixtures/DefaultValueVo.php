<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class DefaultValueVo extends AbstractVo
{
    public int $count = 7;

    public string $label = 'default';

    public ?int $optional = null;

    public int $required;
}
