<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * @template F
 */
interface Bifoldable
{
    /**
     * @template A
     * @template B
     * @template C
     * @param Kind<Kind<F, A>, B> $fab
     * @param C $c
     * @param callable(C, A): C $f
     * @param callable(C, B): C $g
     * @return C
     */
    public function bifoldLeft(Kind $fab, mixed $c, callable $f, callable $g): mixed;
}
