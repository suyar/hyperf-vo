<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Annotation\VoName;

/**
 * #[VoName('')] treats an empty string as unset and falls back to the class-level naming strategy.
 */
#[Vo(camelToSnake: true)]
class EmptyNameVo extends AbstractVo
{
    #[VoName('')]
    public int $someField = 0;

    public int $otherField = 0;
}
