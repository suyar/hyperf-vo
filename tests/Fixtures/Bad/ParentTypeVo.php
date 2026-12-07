<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Bad;

use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\PlainParent;

/**
 * `parent` resolves to the parent class; PlainParent is not annotated, so nested mapping fails at runtime.
 */
#[Vo]
class ParentTypeVo extends PlainParent
{
    public parent $bad;
}
