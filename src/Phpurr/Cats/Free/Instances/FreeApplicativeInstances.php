<?php

declare(strict_types=1);

namespace Phpurr\Cats\Free\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Free\FreeApplicative;
use Phpurr\Cats\Free\FreeApplicativeKind;

/**
 * Typeclass instances for FreeApplicative: Applicative (NOT Monad).
 *
 * FreeApplicative<F, _> forms an Applicative for any type constructor F.
 * Unlike Free, it does NOT provide flatMap — all effects are independent,
 * enabling static analysis.
 *
 * @implements Applicative<FreeApplicativeKind>
 */
final class FreeApplicativeInstances implements Applicative
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        return FreeApplicative::fix($fa)->map($f);
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        return FreeApplicative::fix($ff)->ap(FreeApplicative::fix($fa));
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return FreeApplicative::fix($fa)->map2(FreeApplicative::fix($fb), $f);
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return FreeApplicative::pure($a);
    }
}
