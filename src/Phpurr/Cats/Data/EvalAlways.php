<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * Lazy, NOT memoized — re-evaluated each call.
 *
 * @template A
 * @extends Eval_<A>
 */
final class EvalAlways extends Eval_
{
    /** @var callable(): A */
    public readonly mixed $thunk;

    /**
     * @param callable(): A $thunk
     */
    public function __construct(callable $thunk)
    {
        $this->thunk = $thunk;
    }

    public function value(): mixed
    {
        return ($this->thunk)();
    }
}
