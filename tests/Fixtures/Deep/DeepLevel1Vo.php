<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Deep;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoList;

/**
 * Deep nesting chain level 1 (root): a single nested branch + a level-2 list.
 */
#[Vo]
class DeepLevel1Vo extends AbstractVo
{
    public string $title = '';

    public DeepLevel2Vo $branch;

    /** @var DeepLevel2Vo[] */
    #[VoList(DeepLevel2Vo::class)]
    public array $branches = [];
}
