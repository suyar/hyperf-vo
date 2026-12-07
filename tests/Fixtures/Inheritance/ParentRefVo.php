<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

use Lying\VoMapper\Annotation\Vo;

/**
 * Subclass with a `parent`-typed property. ParentVo is annotated, so nested mapping succeeds.
 */
#[Vo]
class ParentRefVo extends ParentVo
{
    public ?parent $base = null;
}
