<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoIgnore;

#[Vo]
class IgnoreVo extends AbstractVo
{
    public string $visible = '';

    #[VoIgnore]
    public string $secret = 'hidden';
}
