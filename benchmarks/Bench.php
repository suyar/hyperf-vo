<?php

declare(strict_types=1);

namespace Lying\VoMapper\Benchmarks;

use Closure;
use RuntimeException;

/**
 * Reusable benchmarking framework.
 *
 * - run(): registers a timed scenario (warm-up + median across multiple rounds)
 * - metric(): registers a static metric row (size, memory and other non-timed data)
 * - markdown(): outputs grouped Markdown tables in registration order
 *
 * Any benchmark script can reuse this class directly; scenarios are registered by group in Scenarios.
 */
class Bench
{
    /** @var array<string, array<string, array{label: string, iterations: int, ns: float, us: float, ops: float}>> */
    private array $results = [];

    /** @var array<string, list<array{0: string, 1: string}>> */
    private array $metrics = [];

    /** @var list<string> Group registration order */
    private array $groups = [];

    public function __construct(private int $rounds = 5)
    {
    }

    /**
     * Register and execute a timed scenario.
     *
     * @param string $group Group name (also used as the report heading)
     * @param string $key Unique scenario identifier (used for cross-scenario comparison)
     * @param string $label Scenario description shown in the report
     * @param int $iterations Iterations per round
     * @param Closure $scenario Code under test
     */
    public function run(string $group, string $key, string $label, int $iterations, Closure $scenario): void
    {
        $this->registerGroup($group);

        $warmup = max(100, intdiv($iterations, 10));
        for ($i = 0; $i < $warmup; ++$i) {
            $scenario();
        }

        $samples = [];
        for ($round = 0; $round < $this->rounds; ++$round) {
            gc_collect_cycles();
            $start = hrtime(true);
            for ($i = 0; $i < $iterations; ++$i) {
                $scenario();
            }
            $samples[] = (hrtime(true) - $start) / $iterations;
        }

        sort($samples);
        $ns = $samples[intdiv(count($samples), 2)];

        $this->results[$group][$key] = [
            'label' => $label,
            'iterations' => $iterations,
            'ns' => $ns,
            'us' => $ns / 1000,
            'ops' => 1_000_000_000 / $ns,
        ];
    }

    /**
     * Register a static metric (non-timed data such as cache size or memory usage).
     */
    public function metric(string $group, string $label, string $value): void
    {
        $this->registerGroup($group);
        $this->metrics[$group][] = [$label, $value];
    }

    public function ns(string $key, ?string $group = null): float
    {
        foreach ($this->results as $groupName => $entries) {
            if (($group === null || $groupName === $group) && isset($entries[$key])) {
                return $entries[$key]['ns'];
            }
        }

        throw new RuntimeException(sprintf('Bench: unknown scenario "%s"', $key));
    }

    /**
     * Time ratio of target relative to baseline (> 1 means slower).
     */
    public function ratio(string $targetKey, string $baselineKey): float
    {
        return $this->ns($targetKey) / $this->ns($baselineKey);
    }

    /**
     * How many times faster target is than baseline.
     */
    public function speedup(string $targetKey, string $baselineKey): float
    {
        return $this->ns($baselineKey) / $this->ns($targetKey);
    }

    public function markdown(): string
    {
        $markdown = '';

        foreach ($this->groups as $group) {
            $markdown .= sprintf("## %s\n\n", $group);

            if (! empty($this->metrics[$group])) {
                $markdown .= "| 指标 | 数值 |\n| --- | --- |\n";
                foreach ($this->metrics[$group] as [$label, $value]) {
                    $markdown .= sprintf("| %s | %s |\n", $label, $value);
                }
                $markdown .= "\n";
            }

            if (! empty($this->results[$group])) {
                $markdown .= "| 场景 | 迭代 | 中位耗时 (µs/op) | 吞吐 (ops/s) |\n| --- | --- | --- | --- |\n";
                foreach ($this->results[$group] as $entry) {
                    $markdown .= sprintf(
                        "| %s | %s | %.3f | %s |\n",
                        $entry['label'],
                        number_format($entry['iterations']),
                        $entry['us'],
                        number_format((int) $entry['ops']),
                    );
                }
                $markdown .= "\n";
            }
        }

        return $markdown;
    }

    /**
     * Output runtime environment information (Markdown list).
     */
    public static function environment(): string
    {
        $cpuModel = 'unknown';
        if (is_readable('/proc/cpuinfo')) {
            foreach (file('/proc/cpuinfo') as $line) {
                if (str_starts_with($line, 'model name')) {
                    $cpuModel = trim(explode(':', $line, 2)[1]);
                    break;
                }
            }
        }

        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        $opcacheEnabled = is_array($opcache) ? ($opcache['opcache_enabled'] ?? false) : false;
        $jitEnabled = is_array($opcache) ? ($opcache['jit']['enabled'] ?? false) : false;

        return '- PHP: ' . PHP_VERSION . ' (' . PHP_SAPI . ', ' . PHP_OS_FAMILY . ")\n"
            . '- CPU: ' . $cpuModel . "\n"
            . '- OPcache: ' . ($opcacheEnabled ? 'enabled' : 'disabled') . ', JIT: ' . ($jitEnabled ? 'enabled' : 'disabled') . "\n"
            . '- memory_limit: ' . ini_get('memory_limit') . "\n";
    }

    private function registerGroup(string $group): void
    {
        if (! in_array($group, $this->groups, true)) {
            $this->groups[] = $group;
        }
    }
}
