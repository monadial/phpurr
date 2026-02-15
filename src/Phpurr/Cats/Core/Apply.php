<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Weaker version of Applicative — has ap but no pure.
 *
 * @template F
 * @extends Functor<F>
 */
interface Apply extends Functor
{
    /**
     * @template A
     * @template B
     * @param Kind<F, callable(A): B> $ff
     * @param Kind<F, A> $fa
     * @return Kind<F, B>
     */
    public function ap(Kind $ff, Kind $fa): Kind;

    /**
     * @template A
     * @template B
     * @template C
     * @param Kind<F, A> $fa
     * @param Kind<F, B> $fb
     * @param callable(A, B): C $f
     * @return Kind<F, C>
     */
    public function map2(Kind $fa, Kind $fb, callable $f): Kind;
}
