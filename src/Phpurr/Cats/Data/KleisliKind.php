<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * Brand for the Kleisli type constructor.
 *
 * Kleisli<F, A, B> wraps a function A => Kind<F, B>.
 * Since Kleisli has three type parameters (F, A, B), full HKT encoding
 * is impractical. This brand exists for identification purposes.
 */
final class KleisliKind
{
}
