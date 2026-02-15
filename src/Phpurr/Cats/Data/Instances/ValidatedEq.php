<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Data\Validated;

/**
 * Eq instance for Validated<E, A> -- requires Eq<E> and Eq<A> for the inner types.
 *
 * Valid==Valid if values eq, Invalid==Invalid if values eq, Valid!=Invalid.
 *
 * @template E
 * @template A
 * @implements Eq<Validated<E, A>>
 */
final class ValidatedEq implements Eq
{
    /**
     * @param Eq<E> $errorEq
     * @param Eq<A> $validEq
     */
    public function __construct(
        private readonly Eq $errorEq,
        private readonly Eq $validEq,
    ) {
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $x->match(
            fn(mixed $xe) => $y->match(
                fn(mixed $ye) => $this->errorEq->eqv($xe, $ye),
                fn(mixed $_) => false,
            ),
            fn(mixed $xa) => $y->match(
                fn(mixed $_) => false,
                fn(mixed $ya) => $this->validEq->eqv($xa, $ya),
            ),
        );
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return !$this->eqv($x, $y);
    }
}
