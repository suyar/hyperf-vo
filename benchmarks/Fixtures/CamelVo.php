<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * camelCase property → snake_case data key.
 */
#[Vo(camelToSnake: true)]
class CamelVo extends AbstractVo
{
    public int $orderId = 0;

    public string $userName = '';

    public string $totalAmount = '';

    public int $statusCode = 0;

    public string $createdAt = '';
}
