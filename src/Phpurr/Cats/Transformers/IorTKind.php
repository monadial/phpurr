<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

/**
 * Brand for the IorT monad transformer type constructor.
 *
 * IorT<F, A, B> is encoded as Kind<Kind<Kind<IorTKind, F>, A>, B>.
 */
final class IorTKind
{
}
