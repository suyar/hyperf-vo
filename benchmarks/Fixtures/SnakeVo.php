<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * snake_case property → camelCase data key.
 */
#[Vo(snakeToCamel: true)]
class SnakeVo extends AbstractVo
{
    public int $user_id = 0;

    public string $user_name = '';

    public string $created_at = '';
}
