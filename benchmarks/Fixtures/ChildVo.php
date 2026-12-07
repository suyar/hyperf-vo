<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks\Fixtures;

use Lying\VoMapper\Annotation\Vo;

/**
 * Inheritance benchmark: child's own properties plus inherited parent properties.
 */
#[Vo]
class ChildVo extends ParentVo
{
    public string $childField = '';
}
