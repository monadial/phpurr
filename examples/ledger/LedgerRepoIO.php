<?php

declare(strict_types=1);

require_once __DIR__ . '/LedgerAlgebra.php';
require_once __DIR__ . '/Tracer.php';

use Phpurr\Cats\Core\Kind;
use Phpurr\CatsEffect\IO;
use Swoole\Coroutine\Channel;

/**
 * IO implementation of LedgerAlgebra backed by MySQL + Swoole connection pool.
 *
 * Uses a Channel-based connection pool: pop() blocks the *coroutine*
 * (not the process) when empty, allowing other requests to proceed.
 * PDO operations are async via Swoole runtime hooks.
 *
 * @implements LedgerAlgebra<\Phpurr\CatsEffect\IOKind>
 */
final class LedgerRepoIO implements LedgerAlgebra
{
    /** Connections currently checked out (per-worker, coroutine-safe since cooperative) */
    private int $inUse = 0;
    private int $peakInUse = 0;

    public function __construct(private readonly Channel $pool) {}

    /**
     * Create a repo with a connection pool.
     *
     * @return IO<LedgerRepoIO>
     */
    public static function create(string $dsn, string $user, string $pass, int $poolSize = 8): IO
    {
        return IO::delay(function () use ($dsn, $user, $pass, $poolSize) {
            $pool = new Channel($poolSize);
            for ($i = 0; $i < $poolSize; $i++) {
                $pdo = new \PDO($dsn, $user, $pass, [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                ]);
                $pool->push($pdo);
            }
            return new self($pool);
        });
    }

    public function initSchema(): Kind
    {
        return $this->withConnection(function (\PDO $pdo) {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS entries (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    description VARCHAR(255) NOT NULL,
                    amount DECIMAL(10,2) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ');
        });
    }

    public function addEntry(string $description, float $amount): Kind
    {
        return $this->withConnection(function (\PDO $pdo) use ($description, $amount) {
            $stmt = $pdo->prepare('INSERT INTO entries (description, amount) VALUES (?, ?)');
            $stmt->execute([$description, $amount]);
            $id = (int) $pdo->lastInsertId();

            $row = $pdo->prepare('SELECT * FROM entries WHERE id = ?');
            $row->execute([$id]);
            return $row->fetch();
        });
    }

    public function getEntries(int $limit = 100): Kind
    {
        return $this->withConnection(function (\PDO $pdo) use ($limit) {
            $stmt = $pdo->prepare('SELECT * FROM entries ORDER BY id DESC LIMIT ?');
            $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        });
    }

    public function getBalance(): Kind
    {
        return $this->withConnection(function (\PDO $pdo) {
            $row = $pdo->query('SELECT COALESCE(SUM(amount), 0) AS balance FROM entries')->fetch();
            return ['balance' => $row['balance']];
        });
    }

    /** @return array{consumer_num: int, producer_num: int, queue_num: int, in_use: int, peak_in_use: int} */
    public function poolStats(): array
    {
        $stats = $this->pool->stats();
        $stats['in_use'] = $this->inUse;
        $stats['peak_in_use'] = $this->peakInUse;
        return $stats;
    }

    public function poolCapacity(): int
    {
        return $this->pool->capacity;
    }

    /**
     * Borrow a connection from the pool, run the callback, return it.
     *
     * Channel::pop() blocks the coroutine (not the process) when the
     * pool is empty — other request coroutines continue running.
     * Adds tracing spans for pool wait time and DB execution time.
     *
     * @return IO<mixed>
     */
    private function withConnection(callable $fn): IO
    {
        return IO::delay(function () use ($fn) {
            $poolStart = hrtime(true) / 1e6;
            /** @var \PDO $pdo */
            $pdo = $this->pool->pop();
            $this->inUse++;
            if ($this->inUse > $this->peakInUse) {
                $this->peakInUse = $this->inUse;
            }
            $poolEnd = hrtime(true) / 1e6;
            Tracer::addSpan('pool.acquire', 'pool', $poolStart, $poolEnd);

            $dbStart = hrtime(true) / 1e6;
            try {
                return $fn($pdo);
            } finally {
                $dbEnd = hrtime(true) / 1e6;
                Tracer::addSpan('db.query', 'db', $dbStart, $dbEnd);
                $this->inUse--;
                $this->pool->push($pdo);
            }
        });
    }
}
