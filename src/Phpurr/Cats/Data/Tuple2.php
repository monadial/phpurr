<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * A simple product type holding two values.
 *
 * @template A
 * @template B
 */
final class Tuple2
{
    /**
     * @param A $first
     * @param B $second
     */
    public function __construct(
        public readonly mixed $first,
        public readonly mixed $second,
    ) {
    }

    /**
     * Map both components simultaneously.
     *
     * @template C
     * @template D
     * @param callable(A): C $f
     * @param callable(B): D $g
     * @return Tuple2<C, D>
     */
    public function bimap(callable $f, callable $g): self
    {
        return new self($f($this->first), $g($this->second));
    }

    /**
     * Map the first component.
     *
     * @template C
     * @param callable(A): C $f
     * @return Tuple2<C, B>
     */
    public function mapFirst(callable $f): self
    {
        return new self($f($this->first), $this->second);
    }

    /**
     * Map the second component.
     *
     * @template D
     * @param callable(B): D $g
     * @return Tuple2<A, D>
     */
    public function mapSecond(callable $g): self
    {
        return new self($this->first, $g($this->second));
    }

    /**
     * Swap the two components.
     *
     * @return Tuple2<B, A>
     */
    public function swap(): self
    {
        return new self($this->second, $this->first);
    }
}
