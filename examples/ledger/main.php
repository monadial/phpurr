<?php

/**
 * Money Ledger — PHPurr CatsEffect + Swoole Multi-Worker + Tagless Final
 *
 * Demonstrates:
 *   - IOApp with FiberRuntime (Swoole manages its own worker processes)
 *   - Swoole\Http\Server with SWOOLE_BASE mode (multi-process, each with coroutine scheduler)
 *   - Tagless final algebra (LedgerAlgebra interface, LedgerRepoIO implementation)
 *   - Per-worker PDO connection pool via Swoole\Coroutine\Channel
 *   - Async MySQL via PDO + Swoole runtime hooks (hook_flags in server settings)
 *   - PHP 8.5 pipe operator syntax
 *
 * Architecture:
 *   Swoole\Http\Server (SWOOLE_BASE, 16 workers)
 *     ├─ Worker 0: onWorkerStart → PDO pool (4 conns) + LedgerRepoIO
 *     ├─ Worker 1: onWorkerStart → PDO pool (4 conns) + LedgerRepoIO
 *     └─ ... (each request = coroutine within worker, Channel yields when pool empty)
 *
 * Run:
 *   docker compose exec phpurr-85 php examples/ledger/main.php [host] [port] [workers] [pool_size]
 *
 * Test:
 *   curl -s http://localhost:8080/balance
 *   curl -s -X POST http://localhost:8080/entries \
 *     -H 'Content-Type: application/json' \
 *     -d '{"description":"Coffee","amount":-4.50}'
 *   curl -s http://localhost:8080/entries
 *
 * Debug dashboard:
 *   open http://localhost:8080/debug
 *
 * Load test:
 *   k6 run examples/ledger/k6-test.js
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/LedgerAlgebra.php';
require_once __DIR__ . '/LedgerRepoIO.php';
require_once __DIR__ . '/HttpServer.php';

// Register IO/Resource typeclass instances for monadDo() (tagless final)
\Phpurr\CatsEffect\Bootstrap::register();

use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOApp;
use Phpurr\CatsEffect\Std\Deferred;

use function Phpurr\CatsEffect\Syntax\io_flatMap;
use function Phpurr\CatsEffect\Syntax\io_as;

final class LedgerApp extends IOApp
{
    // Uses default FiberRuntime — Swoole\Http\Server manages its own
    // worker processes and coroutine schedulers after fork.

    protected function installSignalHandlers(Deferred $shutdown): void
    {
        // No-op: Swoole\Http\Server handles SIGINT/SIGTERM internally
    }

    protected function run(array $args, Deferred $shutdown): IO
    {
        $host = $args[1] ?? '0.0.0.0';
        $port = (int) ($args[2] ?? 8080);
        $workerNum = (int) ($args[3] ?? 16);
        $poolSize = (int) ($args[4] ?? 4);
        $dsn = 'mysql:host=' . ($_ENV['DB_HOST'] ?? 'mysql') . ';dbname=' . ($_ENV['DB_NAME'] ?? 'ledger');
        $dbUser = $_ENV['DB_USER'] ?? 'root';
        $dbPass = $_ENV['DB_PASS'] ?? 'root';

        $log = fn(string $msg) => IO::delay(fn() => fwrite(STDOUT, $msg . "\n"));

        return $log('PHPurr Ledger (Swoole Multi-Worker + Tagless Final)')
            |> io_flatMap(fn() => $log("Workers: {$workerNum}, Pool/worker: {$poolSize}, Total DB conns: " . ($workerNum * $poolSize)))
            |> io_flatMap(fn() => $log("Listening on http://{$host}:{$port}"))
            |> io_flatMap(fn() => $log("Debug dashboard: http://{$host}:{$port}/debug"))
            |> io_flatMap(fn() => $log('Press Ctrl-C to stop'))
            |> io_flatMap(fn() =>
                HttpServer::serve(
                    HttpServer::create($host, $port, $workerNum),
                    $dsn, $dbUser, $dbPass, $poolSize,
                )
            )
            |> io_as(0);
    }
}

(new LedgerApp())->main($argv);
