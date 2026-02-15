<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

/**
 * Brand for the ContT monad transformer type constructor.
 *
 * ContT<F, R, A> is encoded as Kind<Kind<Kind<ContTKind, F>, R>, A>.
 */
final class ContTKind
{
}
