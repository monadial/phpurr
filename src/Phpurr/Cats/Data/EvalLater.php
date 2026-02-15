<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * Lazy, memoized Eval — computed at most once.
 *
 * @template A
 * @extends Eval_<A>
 */
final class EvalLater extends Eval_
{
    private bool $evaluated = false;

    /** @var A|null */
    private mixed $cachedValue = null;

    /** @var callable(): A */
    private readonly mixed $thunk;

    /**
     * @param callable(): A $thunk
     */
    public function __construct(callable $thunk)
    {
        $this->thunk = $thunk;
    }

    public function value(): mixed
    {
        if (!$this->evaluated) {
            $this->cachedValue = ($this->thunk)();
            $this->evaluated = true;
        }

        return $this->cachedValue;
    }
}
