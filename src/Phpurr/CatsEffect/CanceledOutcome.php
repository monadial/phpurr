<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

/**
 * @extends Outcome<never>
 */
final class CanceledOutcome extends Outcome
{
    public function isSucceeded(): bool { return false; }
    public function isErrored(): bool { return false; }
    public function isCanceled(): bool { return true; }

    public function match(callable $onSucceeded, callable $onErrored, callable $onCanceled): mixed
    {
        return $onCanceled();
    }
}
