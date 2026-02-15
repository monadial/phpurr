<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * @template A
 * @extends Option<A>
 */
final class Some extends Option
{
    /**
     * @param A $value
     */
    public function __construct(
        public readonly mixed $value,
    ) {
    }

    public function match(callable $some, callable $none): mixed
    {
        return $some($this->value);
    }

    public function isDefined(): bool
    {
        return true;
    }

    public function getOrElse(mixed $default): mixed
    {
        return $this->value;
    }

    public function orElse(callable $alternative): Option
    {
        return $this;
    }

    public function getOrNull(): mixed
    {
        return $this->value;
    }
}
