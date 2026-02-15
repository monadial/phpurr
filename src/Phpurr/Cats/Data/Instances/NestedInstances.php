<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Data\Nested;
use Phpurr\Cats\Data\NestedKind;

/**
 * Composed typeclass instances for Nested: Functor, Applicative.
 *
 * Given Functor<F> and Functor<G>, provides Functor<Nested<F, G, _>>.
 * Given Applicative<F> and Applicative<G>, provides Applicative<Nested<F, G, _>>.
 *
 * @template F The outer type constructor brand
 * @template G The inner type constructor brand
 * @implements Applicative<NestedKind>
 */
final class NestedInstances implements Applicative
{
    /**
     * @param Functor<F>|Applicative<F> $outerF
     * @param Functor<G>|Applicative<G> $innerG
     */
    public function __construct(
        private readonly Functor $outerF,
        private readonly Functor $innerG,
    ) {
    }

    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    /**
     * Composed map: F.map(nested.value(), ga => G.map(ga, f))
     */
    public function map(Kind $fa, callable $f): Kind
    {
        $nested = Nested::fix($fa);
        $innerG = $this->innerG;

        return Nested::of(
            $this->outerF->map(
                $nested->value(),
                fn(Kind $ga) => $innerG->map($ga, $f),
            ),
        );
    }

    // --- Apply ---

    /**
     * Composed ap: F.map2(ff.value(), fa.value(), (gf, ga) => G.ap(gf, ga))
     *
     * Requires both F and G to be Applicative.
     */
    public function ap(Kind $ff, Kind $fa): Kind
    {
        assert($this->outerF instanceof Applicative, 'NestedInstances::ap requires outer Applicative');
        assert($this->innerG instanceof Applicative, 'NestedInstances::ap requires inner Applicative');

        $nestedF = Nested::fix($ff);
        $nestedA = Nested::fix($fa);
        $innerG = $this->innerG;

        return Nested::of(
            $this->outerF->map2(
                $nestedF->value(),
                $nestedA->value(),
                fn(Kind $gf, Kind $ga) => $innerG->ap($gf, $ga),
            ),
        );
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->ap($this->map($fa, fn(mixed $a) => fn(mixed $b) => $f($a, $b)), $fb);
    }

    // --- Applicative ---

    /**
     * Composed pure: Nested::of(F.pure(G.pure(a)))
     *
     * Requires both F and G to be Applicative.
     */
    public function pure(mixed $a): Kind
    {
        assert($this->outerF instanceof Applicative, 'NestedInstances::pure requires outer Applicative');
        assert($this->innerG instanceof Applicative, 'NestedInstances::pure requires inner Applicative');

        return Nested::of(
            $this->outerF->pure($this->innerG->pure($a)),
        );
    }
}
