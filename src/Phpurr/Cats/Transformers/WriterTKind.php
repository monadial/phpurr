<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

/**
 * Brand for the WriterT monad transformer type constructor.
 *
 * WriterT<F, W, A> is encoded as Kind<Kind<Kind<WriterTKind, F>, W>, A>.
 */
final class WriterTKind
{
}
