<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Properties are camelCase; JSON keys are snake_case.
 */
#[Vo(camelToSnake: true)]
class CamelToSnakeVo extends AbstractVo
{
    public int $userId = 0;

    public string $userName = '';
}
