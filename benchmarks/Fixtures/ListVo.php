<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoList;

/**
 * Covers #[VoList] list mapping (benchmarks use 100 elements).
 */
#[Vo]
class ListVo extends AbstractVo
{
    public string $title = '';

    /** @var InnerVo[] */
    #[VoList(InnerVo::class)]
    public array $items = [];
}
