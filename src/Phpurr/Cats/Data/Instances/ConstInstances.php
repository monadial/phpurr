<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Data\Const_;
use Phpurr\Cats\Data\Const_Kind;
use Phpurr\Cats\Kernel\Monoid;

/**
 * Typeclass instances for Const_: Applicative (when C is a Monoid), Traverse.
 *
 * The Monoid<C> provides:
 * - `pure(a)` = Const_(monoid.empty())  — lifts into the phantom parameter
 * - `ap(ff, fa)` = Const_(monoid.combine(ff.getConst(), fa.getConst()))
 *
 * Since A is phantom, Functor.map is the identity on the underlying C value.
 * Foldable returns the initial accumulator (Const_ contains C, not A).
 *
 * @template C
 * @implements Applicative<Kind<Const_Kind, C>>
 * @implements Traverse<Kind<Const_Kind, C>>
 */
final class ConstInstances implements Applicative, Traverse
{
    /**
     * @param Monoid<C> $monoid
     */
    public function __construct(
        private readonly Monoid $monoid,
    ) {
    }

    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    /**
     * Map over the phantom type A. Since A is phantom, the underlying C value
     * is unchanged — this effectively returns the same Const_ with a new phantom type.
     */
    public function map(Kind $fa, callable $f): Kind
    {
        // A is phantom; ignore f, just retag
        return Const_::fix($fa)->retag();
    }

    // --- Apply ---

    /**
     * Apply: combine the C values using the Monoid.
     *
     * ff holds a C value, fa holds a C value. The function inside ff is phantom
     * (it doesn't exist at runtime). We combine the two C values.
     */
    public function ap(Kind $ff, Kind $fa): Kind
    {
        $cf = Const_::fix($ff)->getConst();
        $ca = Const_::fix($fa)->getConst();
        return Const_::of($this->monoid->combine($cf, $ca));
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        $ca = Const_::fix($fa)->getConst();
        $cb = Const_::fix($fb)->getConst();
        return Const_::of($this->monoid->combine($ca, $cb));
    }

    // --- Applicative ---

    /**
     * Pure lifts a value into Const_. Since A is phantom, we use the Monoid's
     * empty value for C.
     */
    public function pure(mixed $a): Kind
    {
        return Const_::of($this->monoid->empty());
    }

    // --- Foldable ---

    /**
     * Const_<C, A> holds a C, not an A. There is nothing to fold over,
     * so we return the initial accumulator.
     */
    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        return $b;
    }

    /**
     * Const_<C, A> holds a C, not an A. There is nothing to fold over,
     * so we return the lazy initial value.
     */
    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        return $lb;
    }

    // --- Traverse ---

    /**
     * Traverse the phantom A. Since there is no actual A value to apply f to,
     * we simply wrap the existing Const_ in the target Applicative.
     */
    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind
    {
        return $applicative->pure(Const_::fix($fa)->retag());
    }

    public function sequence(Applicative $applicative, Kind $fga): Kind
    {
        return $this->traverse($applicative, $fga, fn(Kind $ga) => $ga);
    }
}
