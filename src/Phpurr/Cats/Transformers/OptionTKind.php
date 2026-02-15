<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

/**
 * Brand for the OptionT monad transformer type constructor.
 *
 * OptionT<F, A> is encoded as Kind<Kind<OptionTKind, F>, A>.
 */
final class OptionTKind
{
}
