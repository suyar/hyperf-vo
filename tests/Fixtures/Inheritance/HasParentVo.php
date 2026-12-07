<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;

/**
 * A VO holding a nested property of type ParentVo.
 */
#[Vo]
class HasParentVo extends AbstractVo
{
    public ?ParentVo $parent = null;
}
