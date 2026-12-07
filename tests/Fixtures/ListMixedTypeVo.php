<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoList;

/**
 * #[VoList] with different acceptable property types: ?array / mixed / untyped.
 */
#[Vo]
class ListMixedTypeVo extends AbstractVo
{
    #[VoList(InnerVo::class)]
    public ?array $nullableItems = null;

    #[VoList(InnerVo::class)]
    public mixed $mixedItems = null;

    /** @var mixed */
    #[VoList(InnerVo::class)]
    public $untypedItems;
}
