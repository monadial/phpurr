<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

/**
 * @template A
 * @extends Outcome<A>
 */
final class Succeeded extends Outcome
{
    /** @param IO<A> $value */
    public function __construct(
        public readonly IO $value,
    ) {
    }

    public function isSucceeded(): bool { return true; }
    public function isErrored(): bool { return false; }
    public function isCanceled(): bool { return false; }

    public function match(callable $onSucceeded, callable $onErrored, callable $onCanceled): mixed
    {
        return $onSucceeded($this->value);
    }
}
