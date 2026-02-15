<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * The Right case of Ior, containing only a right value.
 *
 * @template A The left type
 * @template B The right type
 * @extends Ior<A, B>
 */
final class IorRight extends Ior
{
    /**
     * @param B $value
     */
    public function __construct(
        public readonly mixed $value,
    ) {
    }

    public function match(callable $left, callable $right, callable $both): mixed
    {
        return $right($this->value);
    }

    public function isLeft(): bool
    {
        return false;
    }

    public function isRight(): bool
    {
        return true;
    }

    public function isBoth(): bool
    {
        return false;
    }
}
