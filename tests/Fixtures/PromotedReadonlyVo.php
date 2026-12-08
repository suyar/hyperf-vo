<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

#[Vo]
class PromotedReadonlyVo extends AbstractVo
{
    public function __construct(
        public readonly int $id = 10,
        public string $name = 'default',
    ) {
    }
}
