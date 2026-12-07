<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * When both naming switches are set, only camelToSnake takes effect.
 */
#[Vo(snakeToCamel: true, camelToSnake: true)]
class BothNamingVo extends AbstractVo
{
    public int $userId = 0;
}
