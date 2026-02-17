<?php

declare(strict_types=1);

/**
 * Request tracing for the IO Runtime Debug Dashboard.
 *
 * Uses Swoole\Table (shared memory via mmap) so traces and per-worker stats
 * are visible across ALL worker processes. Tables are created before fork
 * (in HttpServer::serve) and inherited by all workers.
 *
 * Per-request trace propagation still uses Swoole's per-coroutine context
 * (ArrayObject) — each coroutine (= request) has its own trace.
 */

final class Span
{
    public function __construct(
        public readonly string $name,
        public readonly string $category,
        public readonly float $startMs,
        public float $endMs = 0,
    ) {}

    public function toArray(float $requestStartMs): array
    {
        return [
            'name' => $this->name,
            'category' => $this->category,
            'offsetMs' => round($this->startMs - $requestStartMs, 3),
            'durationMs' => round(max(0, $this->endMs - $this->startMs), 3),
        ];
    }
}

final class RequestTrace
{
    public string $id;
    public string $method = '';
    public string $path = '';
    public int $status = 200;
    public float $startMs = 0;
    public float $endMs = 0;
    public int $workerId = 0;
    public int $coroutineId = 0;
    /** @var Span[] */
    public array $spans = [];

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'method' => $this->method,
            'path' => $this->path,
            'status' => $this->status,
            'durationMs' => round($this->endMs - $this->startMs, 3),
            'workerId' => $this->workerId,
            'coroutineId' => $this->coroutineId,
            'spans' => array_map(fn(Span $s) => $s->toArray($this->startMs), $this->spans),
        ];
    }
}

final class Tracer
{
    private const TRACE_TABLE_SIZE = 1024;

    // Shared memory (set before fork, inherited by all workers)
    private static ?\Swoole\Table $workerStatsTable = null;
    private static ?\Swoole\Table $tracesTable = null;
    private static ?\Swoole\Atomic $traceIndex = null;

    // Per-worker state (set after fork in setWorker)
    private static int $workerId = -1;
    private static int $workerPid = 0;
    private static ?LedgerRepoIO $repo = null;
    private static int $localRequestCount = 0;

    /**
     * Create shared tables. Must be called BEFORE $server->start() (before fork).
     */
    public static function createSharedTables(): array
    {
        $ws = new \Swoole\Table(64);
        $ws->column('pid', \Swoole\Table::TYPE_INT);
        $ws->column('coro_num', \Swoole\Table::TYPE_INT);
        $ws->column('coro_peak', \Swoole\Table::TYPE_INT);
        $ws->column('pool_avail', \Swoole\Table::TYPE_INT);
        $ws->column('pool_cap', \Swoole\Table::TYPE_INT);
        $ws->column('pool_wait', \Swoole\Table::TYPE_INT);
        $ws->column('pool_in_use', \Swoole\Table::TYPE_INT);
        $ws->column('pool_peak', \Swoole\Table::TYPE_INT);
        $ws->column('req_count', \Swoole\Table::TYPE_INT);
        $ws->column('mem_usage', \Swoole\Table::TYPE_INT);
        $ws->column('mem_peak', \Swoole\Table::TYPE_INT);
        $ws->column('last_update', \Swoole\Table::TYPE_FLOAT);
        $ws->create();

        $tr = new \Swoole\Table(self::TRACE_TABLE_SIZE);
        $tr->column('data', \Swoole\Table::TYPE_STRING, 2048);
        $tr->column('timestamp', \Swoole\Table::TYPE_FLOAT);
        $tr->create();

        $idx = new \Swoole\Atomic(0);

        return [$ws, $tr, $idx];
    }

    /**
     * Initialize with shared tables. Called before fork, inherited by workers.
     */
    public static function init(\Swoole\Table $ws, \Swoole\Table $tr, \Swoole\Atomic $idx): void
    {
        self::$workerStatsTable = $ws;
        self::$tracesTable = $tr;
        self::$traceIndex = $idx;
    }

    /**
     * Set per-worker context. Called in onWorkerStart (after fork).
     */
    public static function setWorker(int $id, int $pid, LedgerRepoIO $repo): void
    {
        self::$workerId = $id;
        self::$workerPid = $pid;
        self::$repo = $repo;
    }

    public static function beginRequest(string $method, string $path, int $workerId): void
    {
        $trace = new RequestTrace();
        $trace->id = bin2hex(random_bytes(4));
        $trace->method = $method;
        $trace->path = $path;
        $trace->workerId = $workerId;
        $trace->coroutineId = \Swoole\Coroutine::getCid();
        $trace->startMs = hrtime(true) / 1e6;

        $ctx = \Swoole\Coroutine::getContext();
        $ctx['_trace'] = $trace;
    }

    public static function currentTrace(): ?RequestTrace
    {
        $cid = \Swoole\Coroutine::getCid();
        if ($cid < 0) {
            return null;
        }
        $ctx = \Swoole\Coroutine::getContext();
        return $ctx['_trace'] ?? null;
    }

    public static function addSpan(string $name, string $category, float $startMs, float $endMs): void
    {
        $trace = self::currentTrace();
        if ($trace !== null) {
            $trace->spans[] = new Span($name, $category, $startMs, $endMs);
        }
    }

    public static function endRequest(int $status): void
    {
        $trace = self::currentTrace();
        if ($trace === null) {
            return;
        }

        $trace->status = $status;
        $trace->endMs = hrtime(true) / 1e6;
        self::$localRequestCount++;

        // Write to shared traces table (lock-free ring buffer via atomic)
        if (self::$tracesTable !== null && self::$traceIndex !== null) {
            $idx = (self::$traceIndex->add(1) - 1) % self::TRACE_TABLE_SIZE;
            $json = json_encode($trace->toArray());
            if (strlen($json) <= 2048) {
                self::$tracesTable->set((string) $idx, [
                    'data' => $json,
                    'timestamp' => $trace->endMs,
                ]);
            }
        }

        // Update this worker's stats in shared table
        self::updateWorkerStats();
    }

    private static function updateWorkerStats(): void
    {
        if (self::$workerStatsTable === null || self::$workerId < 0 || self::$repo === null) {
            return;
        }

        $coroStats = \Swoole\Coroutine::stats();
        $poolStats = self::$repo->poolStats();

        self::$workerStatsTable->set((string) self::$workerId, [
            'pid' => self::$workerPid,
            'coro_num' => $coroStats['coroutine_num'] ?? 0,
            'coro_peak' => $coroStats['coroutine_peak_num'] ?? 0,
            'pool_avail' => $poolStats['queue_num'] ?? 0,
            'pool_cap' => self::$repo->poolCapacity(),
            'pool_wait' => $poolStats['consumer_num'] ?? 0,
            'pool_in_use' => $poolStats['in_use'] ?? 0,
            'pool_peak' => $poolStats['peak_in_use'] ?? 0,
            'req_count' => self::$localRequestCount,
            'mem_usage' => memory_get_usage(true),
            'mem_peak' => memory_get_peak_usage(true),
            'last_update' => microtime(true),
        ]);
    }

    // --- Cross-worker reads (from shared tables) ---

    /** @return list<array> Traces from ALL workers, most recent first */
    public static function getAllTraces(int $limit = 50): array
    {
        if (self::$tracesTable === null) {
            return [];
        }

        $all = [];
        foreach (self::$tracesTable as $row) {
            if (empty($row['data']) || $row['timestamp'] <= 0) {
                continue;
            }
            $decoded = json_decode($row['data'], true);
            if ($decoded !== null) {
                $decoded['_ts'] = $row['timestamp'];
                $all[] = $decoded;
            }
        }

        usort($all, static fn($a, $b) => $b['_ts'] <=> $a['_ts']);

        $result = array_slice($all, 0, $limit);
        foreach ($result as &$r) {
            unset($r['_ts']);
        }
        return $result;
    }

    /** @return list<array> Stats for ALL workers */
    public static function getAllWorkerStats(): array
    {
        if (self::$workerStatsTable === null) {
            return [];
        }

        $stats = [];
        foreach (self::$workerStatsTable as $key => $row) {
            if ($row['pid'] <= 0) {
                continue;
            }
            $stats[] = [
                'id' => (int) $key,
                'pid' => $row['pid'],
                'coroutineNum' => $row['coro_num'],
                'coroutinePeak' => $row['coro_peak'],
                'poolAvailable' => $row['pool_avail'],
                'poolCapacity' => $row['pool_cap'],
                'poolWaiting' => $row['pool_wait'],
                'poolInUse' => $row['pool_in_use'],
                'poolPeak' => $row['pool_peak'],
                'requestCount' => $row['req_count'],
                'memoryUsage' => $row['mem_usage'],
                'memoryPeak' => $row['mem_peak'],
                'lastUpdate' => $row['last_update'],
            ];
        }

        usort($stats, static fn($a, $b) => $a['id'] <=> $b['id']);
        return $stats;
    }

    /** Aggregate stats computed from shared traces table */
    public static function getAggregateStats(): array
    {
        $traces = self::getAllTraces(100);
        if (empty($traces)) {
            return ['avgDurationMs' => 0, 'avgPoolWaitMs' => 0, 'avgDbQueryMs' => 0, 'totalRequests' => 0];
        }

        $durations = [];
        $poolWaits = [];
        $dbQueries = [];

        foreach ($traces as $t) {
            $durations[] = $t['durationMs'] ?? 0;
            foreach ($t['spans'] ?? [] as $s) {
                if ($s['category'] === 'pool') {
                    $poolWaits[] = $s['durationMs'] ?? 0;
                } elseif ($s['category'] === 'db') {
                    $dbQueries[] = $s['durationMs'] ?? 0;
                }
            }
        }

        $avg = static fn(array $arr) => empty($arr) ? 0 : round(array_sum($arr) / count($arr), 3);

        // Total requests across all workers
        $totalReqs = 0;
        foreach (self::getAllWorkerStats() as $w) {
            $totalReqs += $w['requestCount'];
        }

        return [
            'avgDurationMs' => $avg($durations),
            'avgPoolWaitMs' => $avg($poolWaits),
            'avgDbQueryMs' => $avg($dbQueries),
            'totalRequests' => $totalReqs,
        ];
    }
}
