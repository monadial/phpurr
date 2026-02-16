<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

/**
 * @extends Outcome<never>
 */
final class Errored extends Outcome
{
    public function __construct(
        public readonly \Throwable $error,
    ) {
    }

    public function isSucceeded(): bool { return false; }
    public function isErrored(): bool { return true; }
    public function isCanceled(): bool { return false; }

    public function match(callable $onSucceeded, callable $onErrored, callable $onCanceled): mixed
    {
        return $onErrored($this->error);
    }
}
