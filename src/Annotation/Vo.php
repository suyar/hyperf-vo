<?php

declare(strict_types=1);

namespace Lying\VoMapper\Annotation;

use Attribute;
use Hyperf\Di\Annotation\AbstractAnnotation;
use Lying\VoMapper\Compiler\ClassPlanCompiler;
use Lying\VoMapper\Compiler\NamingStrategy;
use Lying\VoMapper\VoMapperCollector;

/**
 * Marks a class as a Vo object and triggers execution plan compilation at collection time.
 *
 * Collection performs reflection, type resolution and name conversion; at runtime VoMapper::from / to
 * only consume the compiled artifacts.
 * snakeToCamel and camelToSnake are mutually exclusive; when both are true, only camelToSnake takes effect.
 * Custom keys from #[VoName] take precedence over both.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class Vo extends AbstractAnnotation
{
    public function __construct(
        public bool $snakeToCamel = false,
        public bool $camelToSnake = false,
    ) {
    }

    public function collectClass(string $className): void
    {
        $namingStrategy = NamingStrategy::fromFlags($this->snakeToCamel, $this->camelToSnake);
        VoMapperCollector::set($className, (new ClassPlanCompiler($namingStrategy))->compile($className));
    }
}
