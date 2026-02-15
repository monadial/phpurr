<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * @template F
 * @extends Functor<F>
 */
interface CoflatMap extends Functor
{
    /**
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param callable(Kind<F, A>): B $f
     * @return Kind<F, B>
     */
    public function coflatMap(Kind $fa, callable $f): Kind;

    /**
     * @template A
     * @param Kind<F, A> $fa
     * @return Kind<F, Kind<F, A>>
     */
    public function coflatten(Kind $fa): Kind;
}
