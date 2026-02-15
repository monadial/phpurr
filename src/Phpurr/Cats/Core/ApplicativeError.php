<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * An Applicative that can raise and handle errors.
 *
 * @template F
 * @template E The error type
 * @extends Applicative<F>
 */
interface ApplicativeError extends Applicative
{
    /**
     * @template A
     * @param E $e
     * @return Kind<F, A>
     */
    public function raiseError(mixed $e): Kind;

    /**
     * @template A
     * @param Kind<F, A> $fa
     * @param callable(E): Kind<F, A> $f
     * @return Kind<F, A>
     */
    public function handleErrorWith(Kind $fa, callable $f): Kind;

    /**
     * @template A
     * @param Kind<F, A> $fa
     * @param callable(E): A $f
     * @return Kind<F, A>
     */
    public function handleError(Kind $fa, callable $f): Kind;

    /**
     * @template A
     * @param Kind<F, A> $fa
     * @return Kind<F, \Phpurr\Cats\Data\Either>
     */
    public function attempt(Kind $fa): Kind;
}
