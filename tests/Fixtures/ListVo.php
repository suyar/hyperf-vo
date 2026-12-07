<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoList;

#[Vo]
class ListVo extends AbstractVo
{
    public string $title = '';

    /** @var array<int, InnerVo> */
    #[VoList(InnerVo::class)]
    public array $items = [];
}
