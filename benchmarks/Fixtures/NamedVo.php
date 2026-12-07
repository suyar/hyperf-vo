<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoIgnore;
use Lying\VoMapper\Annotation\VoName;

/**
 * Covers custom keys from #[VoName] and skipping via #[VoIgnore].
 */
#[Vo]
class NamedVo extends AbstractVo
{
    #[VoName('custom_key')]
    public string $customField = '';

    public string $plain = '';

    #[VoIgnore]
    public string $secret = 'hidden';
}
