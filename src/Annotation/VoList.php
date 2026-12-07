<?php

declare(strict_types=1);

namespace Lying\VoMapper\Annotation;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class VoList
{
    public function __construct(public string $class)
    {
    }
}
