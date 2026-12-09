<?php

namespace App\Support;

use Illuminate\Database\Events\QueryExecuted;

class SqlQueryProfiler
{
    private float $startedAt;

    private string $fingerprintSalt;

    /** @var array<int, array<string, mixed>> */
    private array $queries = [];

    private ?string $reportPath = null;

    public function __construct()
    {
        $this->startedAt = microtime(true);
        $this->fingerprintSalt = bin2hex(random_bytes(16));
    }

    public function record(QueryExecuted $event): void
    {
        $template = $this->normalizeSql($event->sql);

        $this->queries[] = [
            'template' => $template,
            'template_hash' => hash('sha256', $template),
            'binding_fingerprint' => hash_hmac(
                'sha256',
                serialize($this->normalizeBindings($event->bindings)),
                $this->fingerprintSalt
            ),
            'duration_ms' => round((float) $event->time, 3),
            'source' => $this->applicationSource(),
        ];
    }

    public function normalizeSql(string $sql): string
    {
        $sql = preg_replace('/(?:\'(?:\'\'|[^\'])*\'|"(?:""|[^"])*")/', "'?'", $sql) ?? $sql;
        $sql = preg_replace('/\b\d+(?:\.\d+)?\b/', '?', $sql) ?? $sql;

        return trim(preg_replace('/\s+/', ' ', $sql) ?? $sql);
    }

    public function writeReport(): void
    {
        if ($this->reportPath !== null) {
            return;
        }

        $templateGroups = collect($this->queries)
            ->groupBy('template_hash')
            ->map(function ($queries) {
                return [
                    'count' => $queries->count(),
                    'total_ms' => round($queries->sum('duration_ms'), 3),
                    'template' => $queries->first()['template'],
                    'sources' => $queries->pluck('source')->filter()->unique()->values()->all(),
                ];
            })
            ->sortByDesc('total_ms')
            ->values();

        $duplicateExecutions = collect($this->queries)
            ->groupBy(fn ($query) => $query['template_hash'].':'.$query['binding_fingerprint'])
            ->filter(fn ($queries) => $queries->count() > 1)
            ->map(fn ($queries) => [
                'count' => $queries->count(),
                'total_ms' => round($queries->sum('duration_ms'), 3),
                'template_hash' => $queries->first()['template_hash'],
                'binding_fingerprint' => $queries->first()['binding_fingerprint'],
            ])
            ->sortByDesc('total_ms')
            ->values();

        $directory = storage_path('logs/performance');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $this->reportPath = $directory.'/sql-profile-'.date('Ymd-His').'-'.getmypid().'.json';
        $route = request()->route();
        $report = [
            'generated_at' => date(DATE_ATOM),
            'request_route' => is_object($route) ? ($route->getName() ?: $route->uri()) : null,
            'response_time_ms' => round((microtime(true) - $this->startedAt) * 1000, 3),
            'query_count' => count($this->queries),
            'query_time_ms' => round(array_sum(array_column($this->queries, 'duration_ms')), 3),
            'templates' => $templateGroups->all(),
            'duplicate_executions' => $duplicateExecutions->all(),
            'queries' => $this->queries,
        ];

        file_put_contents(
            $this->reportPath,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL,
            LOCK_EX
        );
    }

    public function reportPath(): ?string
    {
        return $this->reportPath;
    }

    /** @return array<int, mixed> */
    private function normalizeBindings(array $bindings): array
    {
        return array_map(function ($binding) {
            if ($binding instanceof \DateTimeInterface) {
                return ['type' => 'date', 'value' => $binding->format(DATE_ATOM)];
            }

            if (is_object($binding)) {
                return ['type' => get_class($binding), 'value' => (string) $binding];
            }

            return ['type' => gettype($binding), 'value' => $binding];
        }, $bindings);
    }

    private function applicationSource(): ?string
    {
        $appPath = str_replace('\\', '/', app_path()).'/';

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $file = isset($frame['file']) ? str_replace('\\', '/', $frame['file']) : null;

            if ($file && str_starts_with($file, $appPath) && $file !== str_replace('\\', '/', __FILE__)) {
                return str_replace($appPath, 'app/', $file).':'.($frame['line'] ?? 0);
            }
        }

        return null;
    }
}
