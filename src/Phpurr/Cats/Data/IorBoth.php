<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * The Both case of Ior, containing both left and right values.
 *
 * @template A The left type
 * @template B The right type
 * @extends Ior<A, B>
 */
final class IorBoth extends Ior
{
    /**
     * @param A $left
     * @param B $right
     */
    public function __construct(
        public readonly mixed $left,
        public readonly mixed $right,
    ) {
    }

    public function match(callable $left, callable $right, callable $both): mixed
    {
        return $both($this->left, $this->right);
    }

    public function isLeft(): bool
    {
        return false;
    }

    public function isRight(): bool
    {
        return false;
    }

    public function isBoth(): bool
    {
        return true;
    }
}
