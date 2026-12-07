<?php

declare(strict_types=1);

/**
 * Compare two VoMapper benchmark reports and append a Markdown delta section.
 *
 * Usage: php benchmarks/compare.php <current-report> <previous-report> [baseline-run] [repository]
 */
const LATENCY_HEADER = '中位耗时 (µs/op)';

const CORE_SCENARIOS = [
    'from(array) FlatVo（10 属性）',
    'to() FlatVo（10 属性）',
    'fromMany() 100 条（批量入口）',
    'toMany() 100 条（批量入口）',
    'from(array) WideVo（22 属性）',
    'to() WideVo（22 属性）',
    'from(array) 深嵌套（4 层 + 嵌套列表）',
    'to() 深嵌套（4 层 + 嵌套列表）',
];

/**
 * @return array<string, array{group: string, label: string, us: float}>
 */
function parseScenarios(string $path): array
{
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException(sprintf('Unable to read benchmark report: %s', $path));
    }

    $scenarios = [];
    $group = '';
    $count = count($lines);

    for ($i = 0; $i < $count; ++$i) {
        $line = trim($lines[$i]);

        if (str_starts_with($line, '## ')) {
            $group = trim(substr($line, 3));
            continue;
        }

        if (! str_starts_with($line, '|') || ! str_contains($line, LATENCY_HEADER)) {
            continue;
        }

        // Skip the header and separator, then consume table rows until the next non-table line.
        $i += 2;
        while ($i < $count) {
            $row = trim($lines[$i]);
            if ($row === '' || ! str_starts_with($row, '|')) {
                break;
            }

            $cells = array_map('trim', explode('|', trim($row, '|')));
            $us = str_replace(',', '', $cells[2] ?? '');
            if (count($cells) >= 4 && is_numeric($us)) {
                $label = $cells[0];
                $scenarios[$label] = [
                    'group' => $group,
                    'label' => $label,
                    'us' => (float) $us,
                ];
            }

            ++$i;
        }

        --$i;
    }

    if ($scenarios === []) {
        throw new RuntimeException(sprintf('No benchmark scenarios found in: %s', $path));
    }

    return $scenarios;
}

function escapeCell(string $value): string
{
    return str_replace('|', '\|', $value);
}

function changeLabel(float $previous, float $current): string
{
    $change = ($previous - $current) / $previous * 100;
    if (abs($change) < 1.0) {
        return '持平';
    }

    return $change > 0
        ? sprintf('快 %.1f%%', $change)
        : sprintf('慢 %.1f%%', abs($change));
}

/**
 * @param array<string, array{group: string, previous: float, current: float}> $rows
 * @param list<string> $labels
 */
function renderTable(array $rows, array $labels, bool $withGroup): void
{
    if ($withGroup) {
        echo "| 分组 | 场景 | 上次 (µs/op) | 本次 (µs/op) | 变化 |\n";
        echo "| --- | --- | --- | --- | --- |\n";
    } else {
        echo "| 场景 | 上次 (µs/op) | 本次 (µs/op) | 变化 |\n";
        echo "| --- | --- | --- | --- |\n";
    }

    foreach ($labels as $label) {
        if (! isset($rows[$label])) {
            continue;
        }

        $row = $rows[$label];
        $cells = [
            escapeCell($label),
            sprintf('%.3f', $row['previous']),
            sprintf('%.3f', $row['current']),
            changeLabel($row['previous'], $row['current']),
        ];

        if ($withGroup) {
            array_unshift($cells, escapeCell($row['group']));
        }

        echo '| ' . implode(' | ', $cells) . " |\n";
    }

    echo "\n";
}

if ($argc < 3) {
    fwrite(STDERR, "Usage: php benchmarks/compare.php <current-report> <previous-report> [baseline-run] [repository]\n");
    exit(1);
}

$currentReport = parseScenarios($argv[1]);
$previousReport = parseScenarios($argv[2]);
$baselineRun = $argv[3] ?? '';
$repository = $argv[4] ?? '';

$rows = [];
$faster = 0;
$slower = 0;
$flat = 0;

foreach ($currentReport as $label => $current) {
    if (! isset($previousReport[$label])) {
        continue;
    }

    $previous = $previousReport[$label];
    $rows[$label] = [
        'group' => $current['group'],
        'previous' => $previous['us'],
        'current' => $current['us'],
    ];

    $change = ($previous['us'] - $current['us']) / $previous['us'] * 100;
    if ($change > 1.0) {
        ++$faster;
    } elseif ($change < -1.0) {
        ++$slower;
    } else {
        ++$flat;
    }
}

echo "## 与上次运行对比\n\n";

if ($baselineRun !== '') {
    $baselineLabel = $repository !== ''
        ? sprintf('[#%s](https://github.com/%s/actions/runs/%s)', $baselineRun, $repository, $baselineRun)
        : '#' . $baselineRun;
    echo sprintf("基线运行：%s（同一分支、同一 PHP 版本）。\n\n", $baselineLabel);
}

if ($rows === []) {
    echo "本次报告与上次报告没有可匹配的场景，无法生成对比。\n\n";
    exit(0);
}

echo sprintf(
    "共比较 %d 个场景：更快 %d 个，更慢 %d 个，基本持平 %d 个（变化阈值 ±1%%）。\n\n",
    count($rows),
    $faster,
    $slower,
    $flat,
);

echo "### 关键场景\n\n";
renderTable($rows, CORE_SCENARIOS, false);

$allLabels = array_keys($rows);
echo "<details>\n";
echo sprintf("<summary>全部场景对比（%d 个）</summary>\n\n", count($allLabels));
renderTable($rows, $allLabels, true);
echo "</details>\n\n";

echo "> 中位耗时越低越好；“快/慢”按上次运行的中位耗时计算。共享 CI Runner 存在波动，结果用于趋势参考。\n";
