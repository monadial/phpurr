<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core\Arrow;

use Phpurr\Cats\Core\Kind;

/**
 * @template F
 */
interface Category
{
    /**
     * @template A
     * @return Kind<Kind<F, A>, A>
     */
    public function id(): Kind;

    /**
     * @template A
     * @template B
     * @template C
     * @param Kind<Kind<F, B>, C> $f
     * @param Kind<Kind<F, A>, B> $g
     * @return Kind<Kind<F, A>, C>
     */
    public function compose(Kind $f, Kind $g): Kind;
}
