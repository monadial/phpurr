<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

/**
 * Brand for the EitherT monad transformer type constructor.
 *
 * EitherT<F, E, A> is encoded as Kind<Kind<Kind<EitherTKind, F>, E>, A>.
 */
final class EitherTKind
{
}
