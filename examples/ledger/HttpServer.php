<?php

declare(strict_types=1);

require_once __DIR__ . '/LedgerAlgebra.php';
require_once __DIR__ . '/Tracer.php';
require_once __DIR__ . '/DebugDashboard.php';

use Phpurr\CatsEffect\IO;
use Swoole\Coroutine\Channel;

use function Phpurr\Cats\Syntax\monadDo;

/**
 * Multi-worker Swoole HTTP Server with tracing and debug dashboard.
 *
 * Uses Swoole\Http\Server (standalone process model) with SWOOLE_BASE mode:
 * - Each worker is a separate process with its own coroutine scheduler
 * - Each worker creates its own PDO connection pool (Channel-based)
 * - Each request runs in a coroutine within its worker
 * - All requests are traced for the /debug dashboard waterfall
 */
final class HttpServer
{
    /**
     * Create a Swoole HTTP Server with multi-worker process pool.
     *
     * SWOOLE_BASE mode: each worker has its own reactor thread, maximizing
     * CPU core utilization. No master reactor bottleneck.
     */
    public static function create(string $host, int $port, int $workerNum = 16): \Swoole\Http\Server
    {
        $server = new \Swoole\Http\Server($host, $port, SWOOLE_BASE);
        $server->set([
            'worker_num' => $workerNum,
            'enable_coroutine' => true,
            'hook_flags' => SWOOLE_HOOK_ALL,
            'open_tcp_nodelay' => true,
            'max_request' => 0,
        ]);
        return $server;
    }

    /**
     * Configure and start the server. Blocks until shutdown.
     *
     * Each worker process creates its own PDO connection pool and LedgerRepoIO
     * in the onWorkerStart callback (after fork). Requests are dispatched to
     * the per-worker repo. Channel::pop() yields the coroutine when the pool
     * is empty, allowing other request coroutines to proceed.
     *
     * @return IO<null>
     */
    public static function serve(
        \Swoole\Http\Server $server,
        string $dsn,
        string $user,
        string $pass,
        int $poolSize = 4,
    ): IO {
        return IO::delay(function () use ($server, $dsn, $user, $pass, $poolSize) {
            // Create shared memory tables BEFORE fork — all workers inherit them
            [$ws, $tr, $idx] = Tracer::createSharedTables();
            Tracer::init($ws, $tr, $idx);

            /** @var LedgerRepoIO|null $repo Per-worker repo, set in workerStart */
            $repo = null;

            $server->on('workerStart', function ($server, $workerId) use (&$repo, $dsn, $user, $pass, $poolSize) {
                $pool = new Channel($poolSize);
                for ($i = 0; $i < $poolSize; $i++) {
                    $pool->push(new \PDO($dsn, $user, $pass, [
                        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    ]));
                }
                $repo = new LedgerRepoIO($pool);

                // Register this worker with the tracer (shared table)
                Tracer::setWorker($workerId, $server->worker_pid, $repo);

                // Init schema once (first worker only)
                if ($workerId === 0) {
                    IO::fix($repo->initSchema())->unsafeRunSync();
                }
            });

            $server->on('request', function (\Swoole\Http\Request $request, \Swoole\Http\Response $response) use (&$repo, $server) {
                $method = $request->server['request_method'];
                $path = $request->server['request_uri'];

                // Debug dashboard — not traced
                if (str_starts_with($path, '/debug')) {
                    DebugDashboard::handle($path, $response, $server, $repo);
                    return;
                }

                // Trace the request
                Tracer::beginRequest($method, $path, $server->worker_id);
                try {
                    $status = self::dispatch($method, $path, $request, $response, $repo);
                    Tracer::endRequest($status);
                } catch (\Throwable $e) {
                    $response->status(500);
                    $response->header('Content-Type', 'application/json');
                    $response->end(json_encode(['error' => $e->getMessage()]));
                    Tracer::endRequest(500);
                }
            });

            $server->start();
        });
    }

    private static function dispatch(
        string $method,
        string $path,
        \Swoole\Http\Request $request,
        \Swoole\Http\Response $response,
        LedgerAlgebra $repo,
    ): int {
        $response->header('Content-Type', 'application/json');

        return match (true) {
            $method === 'GET' && $path === '/entries' => self::handleGetEntries($response, $repo),
            $method === 'POST' && $path === '/entries' => self::handlePostEntry($request, $response, $repo),
            $method === 'GET' && $path === '/balance' => self::handleGetBalance($response, $repo),
            default => self::handleNotFound($response),
        };
    }

    private static function handleGetEntries(\Swoole\Http\Response $response, LedgerAlgebra $repo): int
    {
        $ioStart = hrtime(true) / 1e6;
        $result = monadDo(function () use ($repo) {
            $entries = yield $repo->getEntries(100);
            return $entries;
        });
        $entries = IO::fix($result)->unsafeRunSync();
        $ioEnd = hrtime(true) / 1e6;
        Tracer::addSpan('io.monadDo', 'io', $ioStart, $ioEnd);

        $response->end(json_encode($entries));
        return 200;
    }

    private static function handlePostEntry(
        \Swoole\Http\Request $request,
        \Swoole\Http\Response $response,
        LedgerAlgebra $repo,
    ): int {
        $body = json_decode($request->getContent(), true);
        if (!is_array($body) || !isset($body['description'], $body['amount'])) {
            $response->status(400);
            $response->end(json_encode(['error' => 'Required: description, amount']));
            return 400;
        }

        $ioStart = hrtime(true) / 1e6;
        $result = monadDo(function () use ($repo, $body) {
            $entry = yield $repo->addEntry((string) $body['description'], (float) $body['amount']);
            return $entry;
        });
        $entry = IO::fix($result)->unsafeRunSync();
        $ioEnd = hrtime(true) / 1e6;
        Tracer::addSpan('io.monadDo', 'io', $ioStart, $ioEnd);

        $response->status(201);
        $response->end(json_encode($entry));
        return 201;
    }

    private static function handleGetBalance(\Swoole\Http\Response $response, LedgerAlgebra $repo): int
    {
        $ioStart = hrtime(true) / 1e6;
        $result = monadDo(function () use ($repo) {
            $balance = yield $repo->getBalance();
            return $balance;
        });
        $data = IO::fix($result)->unsafeRunSync();
        $ioEnd = hrtime(true) / 1e6;
        Tracer::addSpan('io.monadDo', 'io', $ioStart, $ioEnd);

        $response->end(json_encode($data));
        return 200;
    }

    private static function handleNotFound(\Swoole\Http\Response $response): int
    {
        $response->status(404);
        $response->end(json_encode(['error' => 'Not found']));
        return 404;
    }
}
