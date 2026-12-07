<?php

declare(strict_types=1);

namespace Lying\VoMapper;

/**
 * Hyperf component config provider.
 * Registers VoMapperCollector in the annotation scan collector list so that execution plans for
 * #[Vo] classes are collected during startup.
 */
class ConfigProvider
{
    public function __invoke(): array
    {
        return [
            'annotations' => [
                'scan' => [
                    'collectors' => [
                        VoMapperCollector::class,
                    ],
                ],
            ],
        ];
    }
}
