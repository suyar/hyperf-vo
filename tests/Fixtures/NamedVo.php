<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoName;

#[Vo]
class NamedVo extends AbstractVo
{
    #[VoName('user_id')]
    public int $userId = 0;

    public string $plain = '';
}
