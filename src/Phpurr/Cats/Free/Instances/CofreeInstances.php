<?php

declare(strict_types=1);

namespace Phpurr\Cats\Free\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Comonad;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Free\Cofree;
use Phpurr\Cats\Free\CofreeKind;

/**
 * Typeclass instances for Cofree: Comonad (when F is a Functor).
 *
 * Cofree<F, _> forms a Comonad for any Functor F.
 * The Functor for F is required to map over the branching structure.
 *
 * @implements Comonad<CofreeKind>
 */
final class CofreeInstances implements Comonad
{
    public function __construct(
        private readonly Functor $F,
    ) {
    }

    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        return Cofree::fix($fa)->map($this->F, $f);
    }

    // --- CoflatMap ---

    public function coflatMap(Kind $fa, callable $f): Kind
    {
        return Cofree::fix($fa)->coflatMap($this->F, $f);
    }

    public function coflatten(Kind $fa): Kind
    {
        return Cofree::fix($fa)->coflatten($this->F);
    }

    // --- Comonad ---

    public function extract(Kind $fa): mixed
    {
        return Cofree::fix($fa)->head();
    }
}
