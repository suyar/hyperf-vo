<?php

declare(strict_types=1);

/**
 * VoMapper benchmark entry point (standalone; does not require the Hyperf application to boot).
 *
 * Run: composer benchmark (enables CLI OPcache, matching the CI matrix)
 *
 * Layout:
 * - benchmarks/Bench.php       Reusable timing framework and Markdown report
 * - benchmarks/Scenarios.php   Scenario registration (collection / from / to groups, reusable on their own)
 * - benchmarks/Fixtures/*      Benchmark-only VOs (separate namespace, reusable by other scripts)
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use Lying\VoMapper\Benchmarks\Bench;
use Lying\VoMapper\Benchmarks\Scenarios;

$bench = new Bench(rounds: 5);

Scenarios::register($bench);

$bench->metric('摘要', 'from(array) FlatVo / 手写基线', sprintf('%.2fx 耗时', $bench->ratio('from_flat', 'from_handwritten')));
$bench->metric('摘要', 'to() FlatVo / 手写基线', sprintf('%.2fx 耗时', $bench->ratio('to_flat', 'to_handwritten')));
$bench->metric('摘要', 'from(array) vs 每次反射朴素实现', sprintf('快 %.2fx', $bench->speedup('from_flat', 'from_reflection')));

echo "## 环境\n\n";
echo Bench::environment();
echo "\n";
echo $bench->markdown();
