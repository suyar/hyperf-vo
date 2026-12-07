<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

/**
 * The parent ParentVo is annotated with #[Vo], but this child is not: used to verify that PHP
 * annotations are not inherited downward by default, so the child is not collected independently
 * into the Collector.
 */
class UnannotatedChild extends ParentVo
{
    public string $childField = 'child';
}
