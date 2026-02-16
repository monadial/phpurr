<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Runtime;

use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOFiber;

/**
 * Runtime for executing IO programs.
 * Extensible for ReactPHP, Swoole, or other async runtimes.
 */
interface IORuntime
{
    /**
     * Run IO synchronously, blocking until completion.
     * @template A
     * @param IO<A> $io
     * @return A
     * @throws \Throwable
     */
    public function unsafeRunSync(IO $io): mixed;

    /**
     * Run IO and return a fiber handle.
     * @template A
     * @param IO<A> $io
     * @return IOFiber<A>
     */
    public function unsafeRunFiber(IO $io): IOFiber;

    public function shutdown(): void;
}
