<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoIgnore;
use Lying\VoMapper\Annotation\VoList;
use Lying\VoMapper\Annotation\VoName;

/**
 * Wide-table VO: 22 properties covering scalars, nullable, union types, naming conversion,
 * VoName, VoIgnore, nested objects and VoList.
 */
#[Vo(camelToSnake: true)]
class WideVo extends AbstractVo
{
    public int $id = 0;

    public string $orderNo = '';

    public float $amount = 0.0;

    public bool $paid = false;

    public ?string $remark = null;

    public ?int $userId = null;

    public array $tags = [];

    public mixed $extra = null;

    public int|string $channel = 0;

    public float|int $score = 0;

    #[VoName('display_name')]
    public string $displayName = '';

    #[VoIgnore]
    public string $internalToken = 'hidden';

    public InnerVo $owner;

    /** @var InnerVo[] */
    #[VoList(InnerVo::class)]
    public array $items = [];

    public string $createdAt = '';

    public string $updatedAt = '';

    public ?string $deletedAt = null;

    public int $status = 0;

    public int $version = 0;

    public ?float $discount = null;

    public ?bool $refunded = null;

    public string $currency = 'CNY';
}
