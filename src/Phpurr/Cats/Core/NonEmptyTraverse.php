<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * @template F
 * @extends Traverse<F>
 * @extends Reducible<F>
 */
interface NonEmptyTraverse extends Traverse, Reducible
{
    /**
     * @template G
     * @template A
     * @template B
     * @param Apply<G> $apply
     * @param Kind<F, A> $fa
     * @param callable(A): Kind<G, B> $f
     * @return Kind<G, Kind<F, B>>
     */
    public function nonEmptyTraverse(Apply $apply, Kind $fa, callable $f): Kind;
}
