<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

use Lying\VoMapper\Annotation\Vo;

/**
 * Annotated subclass of ParentVo, used to verify runtime polymorphic export of nested properties
 * (to() exports by the actual object class; from() constructs by the declared type).
 */
#[Vo]
class ChildParentVo extends ParentVo
{
    public string $childField = 'child-default';
}
