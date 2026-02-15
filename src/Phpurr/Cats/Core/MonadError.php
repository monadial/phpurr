<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * A Monad that can raise and handle errors.
 *
 * @template F
 * @template E
 * @extends Monad<F>
 * @extends ApplicativeError<F, E>
 */
interface MonadError extends Monad, ApplicativeError
{
    /**
     * @template A
     * @param Kind<F, A> $fa
     * @param E $error
     * @param callable(A): bool $predicate
     * @return Kind<F, A>
     */
    public function ensure(Kind $fa, mixed $error, callable $predicate): Kind;
}
