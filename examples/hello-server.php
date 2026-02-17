<?php

/**
 * Hello World HTTP Server — PHPurr CatsEffect + Swoole
 *
 * Demonstrates:
 *   - IOApp as structured entry point
 *   - Resource for Swoole HTTP server lifecycle (create → start → shutdown)
 *   - Ref for atomic request counter (shared across coroutines)
 *   - IO::blocking() for the server's blocking event loop
 *   - PHP 8.5 pipe operator syntax
 *
 * Swoole's HTTP server owns the event loop — $server->start() blocks until
 * shutdown. Each request handler runs in a Swoole coroutine, where IO
 * operations (like Ref) execute directly.
 *
 * Run:
 *   docker compose exec phpurr-85 php examples/hello-server.php
 *
 * Test:
 *   curl http://localhost:8080/
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOApp;
use Phpurr\CatsEffect\Resource;
use Phpurr\CatsEffect\Std\Deferred;
use Phpurr\CatsEffect\Std\Ref;

use function Phpurr\CatsEffect\Syntax\io_flatMap;
use function Phpurr\CatsEffect\Syntax\io_as;

final class HelloServer extends IOApp
{
    protected function run(array $args, Deferred $shutdown): IO
    {
        $host = $args[1] ?? '0.0.0.0';
        $port = (int) ($args[2] ?? 8080);

        return Ref::of(0)
            |> io_flatMap(fn(Ref $counter) =>
                $this->serverResource($host, $port, $counter)->use(
                    fn($server) => IO::blocking(fn() => $server->start())
                        |> io_as(0)
                )
                |> io_flatMap(fn(int $code) => $counter->get()
                    |> io_flatMap(fn(int $total) =>
                        IO::delay(fn() => fwrite(STDOUT, "Served {$total} requests total.\n"))
                    )
                    |> io_as($code)
                )
            );
    }

    private function serverResource(string $host, int $port, Ref $counter): Resource
    {
        return Resource::make(
            acquire: IO::delay(function () use ($host, $port, $counter) {
                $server = new \Swoole\Http\Server($host, $port, SWOOLE_BASE);

                $server->set([
                    'worker_num' => 1,
                    'log_level' => SWOOLE_LOG_WARNING,
                ]);

                $server->on('start', function () use ($host, $port) {
                    fwrite(STDOUT, "PHPurr CatsEffect HTTP Server (Swoole)\n");
                    fwrite(STDOUT, "Listening on http://{$host}:{$port}\n");
                    fwrite(STDOUT, "Press Ctrl-C to stop\n");
                });

                $server->on('request', function ($request, $response) use ($counter) {
                    $count = $counter->modify(fn($n) => [$n + 1, $n + 1])
                        ->unsafeRunSync();

                    $body = "Hello from PHPurr CatsEffect! (request #{$count})\n";
                    $response->header('Content-Type', 'text/plain');
                    $response->end($body);
                });

                $server->on('shutdown', function () {
                    fwrite(STDOUT, "Swoole server stopped.\n");
                });

                return $server;
            }),
            release: fn($server) => IO::delay(function () use ($server) {
                $server->shutdown();
            }),
        );
    }
}

(new HelloServer())->main($argv);
