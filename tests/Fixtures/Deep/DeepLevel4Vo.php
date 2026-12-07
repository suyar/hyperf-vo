<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Deep;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Deep nesting chain level 4 (leaf).
 */
#[Vo]
class DeepLevel4Vo extends AbstractVo
{
    public int $id = 0;

    public string $name = '';

    public array $meta = [];
}
