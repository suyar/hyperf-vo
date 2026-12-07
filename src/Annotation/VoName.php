<?php

declare(strict_types=1);

namespace Lying\VoMapper\Annotation;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class VoName
{
    public function __construct(public string $name)
    {
    }
}
