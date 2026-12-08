<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoList;

#[Vo]
class ReadonlyNestedVo extends AbstractVo
{
    public readonly InnerVo $inner;

    /** @var InnerVo[] */
    #[VoList(InnerVo::class)]
    public readonly array $items;

    public function __construct()
    {
        $this->inner = new InnerVo();
        $this->inner->id = 1;
        $this->inner->title = 'inner';

        $item = new InnerVo();
        $item->id = 2;
        $item->title = 'item';
        $this->items = [$item];
    }
}
