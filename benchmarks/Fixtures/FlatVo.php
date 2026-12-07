<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * Baseline benchmark shape: 10 properties covering scalars, nullable, array and mixed.
 */
#[Vo]
class FlatVo extends AbstractVo
{
    public int $id = 0;

    public string $name = '';

    public float $price = 0.0;

    public bool $active = false;

    public ?string $remark = null;

    public array $tags = [];

    public string $createdAt = '';

    public string $updatedAt = '';

    public int $status = 0;

    public mixed $extra = null;
}
