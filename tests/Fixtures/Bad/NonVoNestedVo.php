<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Bad;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\Vo;
use Lying\VoMapper\Tests\Fixtures\Inheritance\PlainParent;

/**
 * A property declared with a non-#[Vo] object type: collection succeeds (treated as nested Vo);
 * at runtime, from / to throw "is not annotated by #[Vo]" when the value is an array or object.
 */
#[Vo]
class NonVoNestedVo extends AbstractVo
{
    public ?PlainParent $target = null;
}
