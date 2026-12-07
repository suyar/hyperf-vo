<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoName;

/**
 * Properties are snake_case; JSON keys are camelCase.
 */
#[Vo(snakeToCamel: true)]
class SnakeToCamelVo extends AbstractVo
{
    public int $user_id = 0;

    public string $user_name = '';

    #[VoName('id')]
    public int $primary_id = 0;
}
