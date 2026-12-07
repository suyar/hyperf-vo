<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Deep;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoList;

/**
 * Deep nesting chain level 3: nested leaf object + nullable leaf + leaf list.
 */
#[Vo]
class DeepLevel3Vo extends AbstractVo
{
    public string $label = '';

    public DeepLevel4Vo $leaf;

    public ?DeepLevel4Vo $maybeLeaf = null;

    /** @var DeepLevel4Vo[] */
    #[VoList(DeepLevel4Vo::class)]
    public array $leaves = [];
}
