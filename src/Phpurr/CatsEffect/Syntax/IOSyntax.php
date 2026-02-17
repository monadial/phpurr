<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Syntax;

use Closure;
use Phpurr\CatsEffect\IO;

/**
 * Curried free functions for use with PHP 8.5 pipe operator (|>).
 *
 * Usage:
 *   IO::pure(42)
 *       |> io_map(fn($x) => $x * 2)
 *       |> io_flatMap(fn($x) => IO::pure($x + 1))
 *       |> io_attempt();
 */

/**
 * @template A
 * @template B
 * @param callable(A): B $f
 * @return \Closure(\Phpurr\CatsEffect\IO<A>): \Phpurr\CatsEffect\IO<B>
 */
function io_map(callable $f): Closure
{
    return static fn (IO $io) => $io->map($f);
}

/**
 * @template A
 * @template B
 * @param callable(A): \Phpurr\CatsEffect\IO<B> $f
 * @return \Closure(\Phpurr\CatsEffect\IO<A>): \Phpurr\CatsEffect\IO<B>
 */
function io_flatMap(callable $f): Closure
{
    return static fn (IO $io) => $io->flatMap($f);
}

/** @return \Closure(\Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\A>): \Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\Either<\Throwable, \Phpurr\CatsEffect\Syntax\A>> */
function io_attempt(): Closure
{
    return static fn (IO $io) => $io->attempt();
}

/**
 * @template A
 * @param callable(\Throwable): \Phpurr\CatsEffect\IO<A> $f
 * @return \Closure(\Phpurr\CatsEffect\IO<A>): \Phpurr\CatsEffect\IO<A>
 */
function io_handleErrorWith(callable $f): Closure
{
    return static fn (IO $io) => $io->handleErrorWith($f);
}

/** @return \Closure(\Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\A>): \Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\IOFiber<\Phpurr\CatsEffect\Syntax\A>> */
function io_start(): Closure
{
    return static fn (IO $io) => $io->start();
}

/**
 * @param \Phpurr\CatsEffect\IO<mixed> $finalizer
 * @return \Closure(\Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\A>): \Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\A>
 */
function io_onCancel(IO $finalizer): Closure
{
    return static fn (IO $io) => $io->onCancel($finalizer);
}

/**
 * @param \Phpurr\CatsEffect\IO<mixed> $finalizer
 * @return \Closure(\Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\A>): \Phpurr\CatsEffect\IO<\Phpurr\CatsEffect\Syntax\A>
 */
function io_guarantee(IO $finalizer): Closure
{
    return static fn (IO $io) => $io->guarantee($finalizer);
}

/**
 * Replace the result with a constant value.
 *
 * @template B
 * @param B $value
 * @return \Closure(\Phpurr\CatsEffect\IO<mixed>): \Phpurr\CatsEffect\IO<B>
 */
function io_as(mixed $value): Closure
{
    return static fn (IO $io) => $io->map(static fn () => $value);
}

/**
 * Replace the result with null.
 *
 * @return \Closure(\Phpurr\CatsEffect\IO<mixed>): \Phpurr\CatsEffect\IO<null>
 */
function io_void(): Closure
{
    return static fn (IO $io) => $io->map(static fn () => null);
}
