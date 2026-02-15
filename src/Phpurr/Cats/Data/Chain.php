<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * Chain is an immutable sequence data structure that allows O(1) append/prepend
 * and amortized O(1) access. Internally uses a tree structure:
 *
 *   Chain<A> = Empty | Singleton(A) | Append(Chain<A>, Chain<A>)
 *
 * @template A
 * @implements Kind<ChainKind, A>
 */
final class Chain implements Kind, BrandAware
{
    private const TAG_EMPTY = 0;
    private const TAG_SINGLETON = 1;
    private const TAG_APPEND = 2;

    /** @var self::TAG_EMPTY|self::TAG_SINGLETON|self::TAG_APPEND */
    private readonly int $tag;

    /** @var A|null For Singleton: the value */
    private readonly mixed $value;

    /** @var Chain<A>|null For Append: left subtree */
    private readonly ?self $left;

    /** @var Chain<A>|null For Append: right subtree */
    private readonly ?self $right;

    /**
     * @return class-string The brand class for Chain.
     */
    public static function brand(): string
    {
        return ChainKind::class;
    }

    /**
     * @param self::TAG_EMPTY|self::TAG_SINGLETON|self::TAG_APPEND $tag
     * @param A|null $value
     * @param Chain<A>|null $left
     * @param Chain<A>|null $right
     */
    private function __construct(int $tag, mixed $value = null, ?self $left = null, ?self $right = null)
    {
        $this->tag = $tag;
        $this->value = $value;
        $this->left = $left;
        $this->right = $right;
    }

    // --- Constructors ---

    /**
     * Create an empty chain.
     *
     * @template B
     * @return Chain<B>
     */
    public static function empty(): self
    {
        /** @var Chain<B> */
        return new self(self::TAG_EMPTY);
    }

    /**
     * Create a singleton chain containing exactly one element.
     *
     * @template B
     * @param B $value
     * @return Chain<B>
     */
    public static function one(mixed $value): self
    {
        return new self(self::TAG_SINGLETON, $value);
    }

    /**
     * Create a chain from an array of elements.
     *
     * @template B
     * @param array<int, B> $items
     * @return Chain<B>
     */
    public static function fromArray(array $items): self
    {
        if ($items === []) {
            return self::empty();
        }
        $items = array_values($items);
        if (count($items) === 1) {
            return self::one($items[0]);
        }
        // Build a balanced tree for efficiency
        return self::fromArrayRange($items, 0, count($items) - 1);
    }

    /**
     * Build a balanced tree from an array range.
     *
     * @template B
     * @param array<int, B> $items
     * @param int $lo
     * @param int $hi
     * @return Chain<B>
     */
    private static function fromArrayRange(array $items, int $lo, int $hi): self
    {
        if ($lo === $hi) {
            return self::one($items[$lo]);
        }
        if ($lo + 1 === $hi) {
            return new self(self::TAG_APPEND, null, self::one($items[$lo]), self::one($items[$hi]));
        }
        $mid = intdiv($lo + $hi, 2);
        return new self(
            self::TAG_APPEND,
            null,
            self::fromArrayRange($items, $lo, $mid),
            self::fromArrayRange($items, $mid + 1, $hi),
        );
    }

    /**
     * Create a chain from a NonEmptyList.
     *
     * @template B
     * @param NonEmptyList<B> $nel
     * @return Chain<B>
     */
    public static function fromNonEmptyList(NonEmptyList $nel): self
    {
        return self::fromArray($nel->toArray());
    }

    // --- Queries ---

    /**
     * Check if the chain is empty.
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return $this->tag === self::TAG_EMPTY;
    }

    /**
     * Check if the chain is non-empty.
     *
     * @return bool
     */
    public function nonEmpty(): bool
    {
        return $this->tag !== self::TAG_EMPTY;
    }

    /**
     * Get the number of elements.
     *
     * @return int<0, max>
     */
    public function count(): int
    {
        return match ($this->tag) {
            self::TAG_EMPTY => 0,
            self::TAG_SINGLETON => 1,
            self::TAG_APPEND => $this->left->count() + $this->right->count(),
        };
    }

    // --- Operations ---

    /**
     * Append an element to the end. O(1).
     *
     * @param A $value
     * @return Chain<A>
     */
    public function append(mixed $value): self
    {
        if ($this->tag === self::TAG_EMPTY) {
            return self::one($value);
        }
        return new self(self::TAG_APPEND, null, $this, self::one($value));
    }

    /**
     * Prepend an element to the front. O(1).
     *
     * @param A $value
     * @return Chain<A>
     */
    public function prepend(mixed $value): self
    {
        if ($this->tag === self::TAG_EMPTY) {
            return self::one($value);
        }
        return new self(self::TAG_APPEND, null, self::one($value), $this);
    }

    /**
     * Concatenate two chains. O(1).
     *
     * @param Chain<A> $other
     * @return Chain<A>
     */
    public function concat(self $other): self
    {
        if ($this->tag === self::TAG_EMPTY) {
            return $other;
        }
        if ($other->tag === self::TAG_EMPTY) {
            return $this;
        }
        return new self(self::TAG_APPEND, null, $this, $other);
    }

    /**
     * Flatten the tree to an array. O(n).
     *
     * @return array<int, A>
     */
    public function toArray(): array
    {
        if ($this->tag === self::TAG_EMPTY) {
            return [];
        }
        if ($this->tag === self::TAG_SINGLETON) {
            return [$this->value];
        }
        // Iterative tree traversal using a stack to avoid stack overflow
        $result = [];
        $stack = [$this];
        while ($stack !== []) {
            $node = array_pop($stack);
            switch ($node->tag) {
                case self::TAG_EMPTY:
                    break;
                case self::TAG_SINGLETON:
                    $result[] = $node->value;
                    break;
                case self::TAG_APPEND:
                    // Push right first so left is processed first (LIFO)
                    $stack[] = $node->right;
                    $stack[] = $node->left;
                    break;
            }
        }
        return $result;
    }

    /**
     * Get the first element as an Option.
     *
     * @return Option<A>
     */
    public function headOption(): Option
    {
        return match ($this->tag) {
            self::TAG_EMPTY => Option::none(),
            self::TAG_SINGLETON => Option::some($this->value),
            self::TAG_APPEND => $this->left->nonEmpty()
                ? $this->left->headOption()
                : $this->right->headOption(),
        };
    }

    /**
     * Get the last element as an Option.
     *
     * @return Option<A>
     */
    public function lastOption(): Option
    {
        return match ($this->tag) {
            self::TAG_EMPTY => Option::none(),
            self::TAG_SINGLETON => Option::some($this->value),
            self::TAG_APPEND => $this->right->nonEmpty()
                ? $this->right->lastOption()
                : $this->left->lastOption(),
        };
    }

    /**
     * Split the chain into head and tail.
     * Returns null if the chain is empty, otherwise a Tuple2<A, Chain<A>>.
     *
     * @return Tuple2<A, Chain<A>>|null
     */
    public function uncons(): ?Tuple2
    {
        if ($this->tag === self::TAG_EMPTY) {
            return null;
        }
        $arr = $this->toArray();
        $head = $arr[0];
        $tail = array_slice($arr, 1);
        return new Tuple2($head, self::fromArray($tail));
    }

    /**
     * Map a function over all elements.
     *
     * @template B
     * @param callable(A): B $f
     * @return Chain<B>
     */
    public function map(callable $f): self
    {
        return match ($this->tag) {
            self::TAG_EMPTY => self::empty(),
            self::TAG_SINGLETON => self::one($f($this->value)),
            self::TAG_APPEND => new self(
                self::TAG_APPEND,
                null,
                $this->left->map($f),
                $this->right->map($f),
            ),
        };
    }

    /**
     * flatMap over the chain.
     *
     * @template B
     * @param callable(A): Chain<B> $f
     * @return Chain<B>
     */
    public function flatMap(callable $f): self
    {
        return match ($this->tag) {
            self::TAG_EMPTY => self::empty(),
            self::TAG_SINGLETON => $f($this->value),
            self::TAG_APPEND => $this->left->flatMap($f)->concat($this->right->flatMap($f)),
        };
    }

    /**
     * Filter elements by predicate.
     *
     * @param callable(A): bool $predicate
     * @return Chain<A>
     */
    public function filter(callable $predicate): self
    {
        return self::fromArray(array_values(array_filter($this->toArray(), $predicate)));
    }

    /**
     * Convert to a NonEmptyChain, returns null if empty.
     *
     * @return NonEmptyChain<A>|null
     */
    public function toNonEmptyChain(): ?NonEmptyChain
    {
        return NonEmptyChain::fromChain($this);
    }

    /**
     * Convert to a NonEmptyList, returns null if empty.
     *
     * @return NonEmptyList<A>|null
     */
    public function toNonEmptyList(): ?NonEmptyList
    {
        return NonEmptyList::fromArray($this->toArray());
    }

    /**
     * Check structural equality (by comparing toArray output).
     *
     * @param Chain<A> $other
     * @return bool
     */
    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /**
     * Safe downcast from Kind<ChainKind, A> to Chain<A>.
     *
     * @template B
     * @param Kind<ChainKind, B> $kind
     * @return Chain<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
