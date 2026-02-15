<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

/**
 * Brand for the StateT monad transformer type constructor.
 *
 * StateT<F, S, A> is encoded as Kind<Kind<Kind<StateTKind, F>, S>, A>.
 */
final class StateTKind
{
}
