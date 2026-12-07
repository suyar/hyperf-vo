<?php

declare(strict_types=1);

namespace Lying\VoMapper\Tests\Fixtures\Inheritance;

use Lying\VoMapper\AbstractVo;
use Lying\VoMapper\Annotation\VoIgnore;
use Lying\VoMapper\Annotation\VoName;

/**
 * Plain parent class (not annotated with #[Vo]), used to verify whether the parent's public
 * properties and annotations are collected when inherited by a subclass.
 */
class PlainParent extends AbstractVo
{
    public string $parentField = 'parent-default';

    #[VoName('renamed_in_parent')]
    public int $parentRenamed = 0;

    #[VoIgnore]
    public string $parentSecret = 'hidden';
}
