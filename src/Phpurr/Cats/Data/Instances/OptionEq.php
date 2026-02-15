<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Data\Option;

/**
 * Eq instance for Option<A> -- requires Eq<A> for the inner type.
 *
 * @template A
 * @implements Eq<Option<A>>
 */
final class OptionEq implements Eq
{
    /**
     * @param Eq<A> $innerEq
     */
    public function __construct(
        private readonly Eq $innerEq,
    ) {
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $x->match(
            some: fn(mixed $a) => $y->match(
                some: fn(mixed $b) => $this->innerEq->eqv($a, $b),
                none: fn() => false,
            ),
            none: fn() => $y->match(
                some: fn(mixed $_) => false,
                none: fn() => true,
            ),
        );
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return !$this->eqv($x, $y);
    }
}
