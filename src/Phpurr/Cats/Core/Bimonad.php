<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Both a Monad and a Comonad.
 *
 * @template F
 * @extends Monad<F>
 * @extends Comonad<F>
 */
interface Bimonad extends Monad, Comonad
{
}
