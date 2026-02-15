<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * Internal: represents a flatMap chain for stack-safe evaluation.
 *
 * @template A
 * @template B
 * @extends Eval_<B>
 */
final class EvalFlatMap extends Eval_
{
    /**
     * @param Eval_<A> $source
     * @param callable(A): Eval_<B> $fn
     */
    public function __construct(
        public readonly Eval_ $source,
        public readonly mixed $fn,
    ) {
    }

    public function value(): mixed
    {
        return Eval_::trampoline($this);
    }
}
