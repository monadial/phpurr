<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * @template F
 * @extends Invariant<F>
 */
interface Contravariant extends Invariant
{
    /**
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param callable(B): A $f
     * @return Kind<F, B>
     */
    public function contramap(Kind $fa, callable $f): Kind;
}
