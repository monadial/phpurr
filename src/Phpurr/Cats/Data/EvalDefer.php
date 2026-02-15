<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * Deferred Eval — delegates to another Eval via thunk.
 * This is the key to stack safety: chains of Defer are trampolined in value().
 *
 * @template A
 * @extends Eval_<A>
 */
final class EvalDefer extends Eval_
{
    /** @var callable(): Eval_<A> */
    public readonly mixed $thunk;

    /**
     * @param callable(): Eval_<A> $thunk
     */
    public function __construct(callable $thunk)
    {
        $this->thunk = $thunk;
    }

    public function value(): mixed
    {
        return Eval_::trampoline($this);
    }
}
