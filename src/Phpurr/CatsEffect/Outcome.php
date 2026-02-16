<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

/**
 * Three-way result of a fiber computation.
 *
 * @template A
 */
abstract class Outcome
{
    /**
     * @template B
     * @param IO<B> $io
     * @return Succeeded<B>
     */
    public static function succeeded(IO $io): Succeeded
    {
        return new Succeeded($io);
    }

    public static function errored(\Throwable $error): Errored
    {
        return new Errored($error);
    }

    public static function canceled(): CanceledOutcome
    {
        return new CanceledOutcome();
    }

    abstract public function isSucceeded(): bool;
    abstract public function isErrored(): bool;
    abstract public function isCanceled(): bool;

    /**
     * @template B
     * @param callable(IO<A>): B $onSucceeded
     * @param callable(\Throwable): B $onErrored
     * @param callable(): B $onCanceled
     * @return B
     */
    abstract public function match(callable $onSucceeded, callable $onErrored, callable $onCanceled): mixed;
}
