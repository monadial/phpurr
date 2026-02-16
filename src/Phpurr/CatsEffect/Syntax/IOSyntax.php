<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Syntax;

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
 * @return \Closure(IO<A>): IO<B>
 */
function io_map(callable $f): \Closure
{
    return fn(IO $io) => $io->map($f);
}

/**
 * @template A
 * @template B
 * @param callable(A): IO<B> $f
 * @return \Closure(IO<A>): IO<B>
 */
function io_flatMap(callable $f): \Closure
{
    return fn(IO $io) => $io->flatMap($f);
}

/**
 * @return \Closure(IO<A>): IO<Either<\Throwable, A>>
 */
function io_attempt(): \Closure
{
    return fn(IO $io) => $io->attempt();
}

/**
 * @template A
 * @param callable(\Throwable): IO<A> $f
 * @return \Closure(IO<A>): IO<A>
 */
function io_handleErrorWith(callable $f): \Closure
{
    return fn(IO $io) => $io->handleErrorWith($f);
}

/**
 * @return \Closure(IO<A>): IO<IOFiber<A>>
 */
function io_start(): \Closure
{
    return fn(IO $io) => $io->start();
}

/**
 * @param IO<mixed> $finalizer
 * @return \Closure(IO<A>): IO<A>
 */
function io_onCancel(IO $finalizer): \Closure
{
    return fn(IO $io) => $io->onCancel($finalizer);
}

/**
 * @param IO<mixed> $finalizer
 * @return \Closure(IO<A>): IO<A>
 */
function io_guarantee(IO $finalizer): \Closure
{
    return fn(IO $io) => $io->guarantee($finalizer);
}

/**
 * Replace the result with a constant value.
 *
 * @template B
 * @param B $value
 * @return \Closure(IO<mixed>): IO<B>
 */
function io_as(mixed $value): \Closure
{
    return fn(IO $io) => $io->map(fn() => $value);
}

/**
 * Replace the result with null.
 *
 * @return \Closure(IO<mixed>): IO<null>
 */
function io_void(): \Closure
{
    return fn(IO $io) => $io->map(fn() => null);
}
