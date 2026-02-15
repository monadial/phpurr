<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * A non-empty list: guaranteed to have at least one element.
 * Represented as a head element and a (possibly empty) tail array.
 *
 * @template A
 * @implements Kind<NonEmptyListKind, A>
 */
final class NonEmptyList implements Kind, BrandAware
{
    /**
     * @return class-string The brand class for NonEmptyList.
     */
    public static function brand(): string
    {
        return NonEmptyListKind::class;
    }

    /**
     * @param A $head
     * @param array<int, A> $tail
     */
    private function __construct(
        private readonly mixed $head,
        private readonly array $tail,
    ) {
    }

    /**
     * Create a NonEmptyList from one or more values.
     *
     * @template B
     * @param B $head
     * @param B ...$rest
     * @return NonEmptyList<B>
     */
    public static function of(mixed $head, mixed ...$rest): self
    {
        return new self($head, array_values($rest));
    }

    /**
     * Create a NonEmptyList from a head and tail array.
     *
     * @template B
     * @param B $head
     * @param array<int, B> $tail
     * @return NonEmptyList<B>
     */
    public static function fromHeadTail(mixed $head, array $tail): self
    {
        return new self($head, array_values($tail));
    }

    /**
     * Create a NonEmptyList from a non-empty array.
     * Returns null if the array is empty.
     *
     * @template B
     * @param array<int, B> $array
     * @return NonEmptyList<B>|null
     */
    public static function fromArray(array $array): ?self
    {
        if ($array === []) {
            return null;
        }
        $values = array_values($array);
        return new self($values[0], array_slice($values, 1));
    }

    /**
     * @return A
     */
    public function head(): mixed
    {
        return $this->head;
    }

    /**
     * @return array<int, A>
     */
    public function tail(): array
    {
        return $this->tail;
    }

    /**
     * Get all elements as an array.
     *
     * @return array<int, A>
     */
    public function toArray(): array
    {
        return [$this->head, ...$this->tail];
    }

    /**
     * Prepend an element to the front.
     *
     * @param A $value
     * @return NonEmptyList<A>
     */
    public function prepend(mixed $value): self
    {
        return new self($value, [$this->head, ...$this->tail]);
    }

    /**
     * Append an element to the end.
     *
     * @param A $value
     * @return NonEmptyList<A>
     */
    public function append(mixed $value): self
    {
        return new self($this->head, [...$this->tail, $value]);
    }

    /**
     * Concatenate with another NonEmptyList.
     *
     * @param NonEmptyList<A> $other
     * @return NonEmptyList<A>
     */
    public function concat(self $other): self
    {
        return new self($this->head, [...$this->tail, ...$other->toArray()]);
    }

    /**
     * Get the number of elements.
     *
     * @return positive-int
     */
    public function count(): int
    {
        return 1 + count($this->tail);
    }

    /**
     * Safe downcast from Kind<NonEmptyListKind, A> to NonEmptyList<A>.
     *
     * @template B
     * @param Kind<NonEmptyListKind, B> $kind
     * @return NonEmptyList<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
