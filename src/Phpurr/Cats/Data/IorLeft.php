<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * The Left case of Ior, containing only a left value.
 *
 * @template A The left type
 * @template B The right type
 * @extends Ior<A, B>
 */
final class IorLeft extends Ior
{
    /**
     * @param A $value
     */
    public function __construct(
        public readonly mixed $value,
    ) {
    }

    public function match(callable $left, callable $right, callable $both): mixed
    {
        return $left($this->value);
    }

    public function isLeft(): bool
    {
        return true;
    }

    public function isRight(): bool
    {
        return false;
    }

    public function isBoth(): bool
    {
        return false;
    }
}
