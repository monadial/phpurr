<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Data\Either;

/**
 * Eq instance for Either<E, A> -- requires Eq<E> and Eq<A> for the inner types.
 *
 * Left==Left if values eq, Right==Right if values eq, Left!=Right.
 *
 * @template E
 * @template A
 * @implements Eq<Either<E, A>>
 */
final class EitherEq implements Eq
{
    /**
     * @param Eq<E> $leftEq
     * @param Eq<A> $rightEq
     */
    public function __construct(
        private readonly Eq $leftEq,
        private readonly Eq $rightEq,
    ) {
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $x->match(
            fn(mixed $xe) => $y->match(
                fn(mixed $ye) => $this->leftEq->eqv($xe, $ye),
                fn(mixed $_) => false,
            ),
            fn(mixed $xa) => $y->match(
                fn(mixed $_) => false,
                fn(mixed $ya) => $this->rightEq->eqv($xa, $ya),
            ),
        );
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return !$this->eqv($x, $y);
    }
}
