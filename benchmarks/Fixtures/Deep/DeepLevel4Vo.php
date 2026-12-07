<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures\Deep;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Deep nesting benchmark level 4 (leaf).
 */
#[Vo]
class DeepLevel4Vo extends AbstractVo
{
    public int $id = 0;

    public string $name = '';

    public array $meta = [];
}
