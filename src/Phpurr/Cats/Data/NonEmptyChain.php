<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * NonEmptyChain is a Chain that is guaranteed to have at least one element.
 * Wraps a Chain and provides a non-empty guarantee at the type level.
 *
 * @template A
 * @implements Kind<NonEmptyChainKind, A>
 */
final class NonEmptyChain implements Kind, BrandAware
{
    /**
     * @return class-string The brand class for NonEmptyChain.
     */
    public static function brand(): string
    {
        return NonEmptyChainKind::class;
    }

    /**
     * @param Chain<A> $chain The underlying non-empty chain.
     */
    private function __construct(
        private readonly Chain $chain,
    ) {
    }

    // --- Constructors ---

    /**
     * Create a NonEmptyChain with a single element.
     *
     * @template B
     * @param B $value
     * @return NonEmptyChain<B>
     */
    public static function one(mixed $value): self
    {
        return new self(Chain::one($value));
    }

    /**
     * Create a NonEmptyChain from one or more values.
     *
     * @template B
     * @param B $head
     * @param B ...$rest
     * @return NonEmptyChain<B>
     */
    public static function of(mixed $head, mixed ...$rest): self
    {
        return new self(Chain::fromArray([$head, ...array_values($rest)]));
    }

    /**
     * Create a NonEmptyChain from a Chain.
     * Returns null if the chain is empty.
     *
     * @template B
     * @param Chain<B> $chain
     * @return NonEmptyChain<B>|null
     */
    public static function fromChain(Chain $chain): ?self
    {
        if ($chain->isEmpty()) {
            return null;
        }
        return new self($chain);
    }

    /**
     * Create a NonEmptyChain from a non-empty array.
     * Returns null if the array is empty.
     *
     * @template B
     * @param array<int, B> $items
     * @return NonEmptyChain<B>|null
     */
    public static function fromArray(array $items): ?self
    {
        if ($items === []) {
            return null;
        }
        return new self(Chain::fromArray($items));
    }

    /**
     * Create a NonEmptyChain from a NonEmptyList.
     *
     * @template B
     * @param NonEmptyList<B> $nel
     * @return NonEmptyChain<B>
     */
    public static function fromNonEmptyList(NonEmptyList $nel): self
    {
        return new self(Chain::fromNonEmptyList($nel));
    }

    // --- Accessors ---

    /**
     * Get the first element. Always succeeds since the chain is non-empty.
     *
     * @return A
     */
    public function head(): mixed
    {
        // headOption always returns Some for non-empty chains
        return $this->chain->headOption()->getOrNull();
    }

    /**
     * Get the last element. Always succeeds since the chain is non-empty.
     *
     * @return A
     */
    public function last(): mixed
    {
        return $this->chain->lastOption()->getOrNull();
    }

    /**
     * Get the tail as a Chain (may be empty).
     *
     * @return Chain<A>
     */
    public function tail(): Chain
    {
        $uncons = $this->chain->uncons();
        return $uncons !== null ? $uncons->second : Chain::empty();
    }

    /**
     * Get the underlying Chain.
     *
     * @return Chain<A>
     */
    public function toChain(): Chain
    {
        return $this->chain;
    }

    /**
     * Get all elements as an array.
     *
     * @return array<int, A>
     */
    public function toArray(): array
    {
        return $this->chain->toArray();
    }

    /**
     * Convert to a NonEmptyList.
     *
     * @return NonEmptyList<A>
     */
    public function toNonEmptyList(): NonEmptyList
    {
        $arr = $this->toArray();
        return NonEmptyList::fromHeadTail($arr[0], array_slice($arr, 1));
    }

    /**
     * Get the number of elements.
     *
     * @return positive-int
     */
    public function count(): int
    {
        return $this->chain->count();
    }

    // --- Operations ---

    /**
     * Append an element to the end. O(1).
     *
     * @param A $value
     * @return NonEmptyChain<A>
     */
    public function append(mixed $value): self
    {
        return new self($this->chain->append($value));
    }

    /**
     * Prepend an element to the front. O(1).
     *
     * @param A $value
     * @return NonEmptyChain<A>
     */
    public function prepend(mixed $value): self
    {
        return new self($this->chain->prepend($value));
    }

    /**
     * Concatenate with another NonEmptyChain. O(1).
     *
     * @param NonEmptyChain<A> $other
     * @return NonEmptyChain<A>
     */
    public function concat(self $other): self
    {
        return new self($this->chain->concat($other->chain));
    }

    /**
     * Concatenate with a Chain. O(1).
     *
     * @param Chain<A> $other
     * @return NonEmptyChain<A>
     */
    public function concatChain(Chain $other): self
    {
        return new self($this->chain->concat($other));
    }

    /**
     * Map a function over all elements.
     *
     * @template B
     * @param callable(A): B $f
     * @return NonEmptyChain<B>
     */
    public function map(callable $f): self
    {
        return new self($this->chain->map($f));
    }

    /**
     * flatMap over the non-empty chain.
     *
     * @template B
     * @param callable(A): NonEmptyChain<B> $f
     * @return NonEmptyChain<B>
     */
    public function flatMap(callable $f): self
    {
        $resultChain = $this->chain->flatMap(fn(mixed $a) => $f($a)->toChain());
        // Result is guaranteed non-empty because input is non-empty and f always returns non-empty
        return new self($resultChain);
    }

    /**
     * Check structural equality (by comparing toArray output).
     *
     * @param NonEmptyChain<A> $other
     * @return bool
     */
    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /**
     * Safe downcast from Kind<NonEmptyChainKind, A> to NonEmptyChain<A>.
     *
     * @template B
     * @param Kind<NonEmptyChainKind, B> $kind
     * @return NonEmptyChain<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
