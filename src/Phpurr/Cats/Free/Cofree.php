<?php

declare(strict_types=1);

namespace Phpurr\Cats\Free;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Functor;

/**
 * Cofree comonad — the dual of Free.
 *
 * Cofree<F, A> pairs a value A (the "head" / annotation) with a branching
 * structure F[Cofree<F, A>] (the "tail"). This creates an F-branching tree
 * where every node is annotated with a value of type A.
 *
 * Common uses:
 * - Cofree<Id, A>: infinite stream of A's
 * - Cofree<Option, A>: non-empty list (each node has an optional next)
 * - Cofree<Pair, A>: infinite binary tree annotated with A
 *
 * @template F The branching functor brand
 * @template A The annotation/value type
 * @implements Kind<CofreeKind, A>
 */
final class Cofree implements Kind, BrandAware
{
    /**
     * @param A $head The value at this node
     * @param Kind<F, Cofree<F, A>> $tail The branching subtree
     */
    private function __construct(
        private readonly mixed $head,
        private readonly Kind $tail,
    ) {
    }

    /**
     * @return class-string The brand class for Cofree.
     */
    public static function brand(): string
    {
        return CofreeKind::class;
    }

    // --- Constructor ---

    /**
     * Create a Cofree node with a head value and a tail.
     *
     * @template F2
     * @template B
     * @param B $head
     * @param Kind<F2, Cofree<F2, B>|null> $tail
     * @return Cofree<F2, B>
     */
    public static function of(mixed $head, Kind $tail): self
    {
        return new self($head, $tail);
    }

    // --- Observers ---

    /**
     * Get the value at this node.
     *
     * @return A
     */
    public function head(): mixed
    {
        return $this->head;
    }

    /**
     * Get the branching subtree.
     *
     * @return Kind<F, Cofree<F, A>>
     */
    public function tail(): Kind
    {
        return $this->tail;
    }

    // --- Operations ---

    /**
     * Map over all values in this Cofree structure.
     * Requires the Functor instance for F to map over the tail.
     *
     * @template B
     * @param Functor $F The functor instance for the branching functor
     * @param callable(A): B $f
     * @return Cofree<F, B>
     */
    public function map(Functor $F, callable $f): self
    {
        return new self(
            $f($this->head),
            $F->map($this->tail, fn(mixed $child) => $child instanceof self
                ? $child->map($F, $f)
                : $child
            ),
        );
    }

    /**
     * Transform the branching functor F into G via a natural transformation.
     * This changes the "shape" of the tree without changing the values.
     *
     * @template G
     * @param callable(Kind<F, mixed>): Kind<G, mixed> $nt Natural transformation F ~> G
     * @return Cofree<G, A>
     */
    public function mapBranchingFactor(callable $nt): self
    {
        return new self(
            $this->head,
            $nt($this->tail),
        );
    }

    /**
     * Extend the Cofree with a function that has access to each sub-Cofree.
     * Requires the Functor instance for F.
     *
     * @template B
     * @param Functor $F The functor instance for the branching functor
     * @param callable(Cofree<F, A>): B $f
     * @return Cofree<F, B>
     */
    public function coflatMap(Functor $F, callable $f): self
    {
        return new self(
            $f($this),
            $F->map($this->tail, fn(mixed $child) => $child instanceof self
                ? $child->coflatMap($F, $f)
                : $child
            ),
        );
    }

    /**
     * Coflatten: wrap each sub-Cofree into the head position.
     *
     * @param Functor $F The functor instance for the branching functor
     * @return Cofree<F, Cofree<F, A>>
     */
    public function coflatten(Functor $F): self
    {
        return $this->coflatMap($F, fn(self $w) => $w);
    }

    // --- Kind machinery ---

    /**
     * Safe downcast from Kind<CofreeKind, A> to Cofree<F, A>.
     *
     * @template F2
     * @template B
     * @param Kind<CofreeKind, B> $kind
     * @return Cofree<F2, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
