<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Transformers\ContT;
use Phpurr\Cats\Transformers\ContTKind;

/**
 * Typeclass instances for ContT<F, R, _>: Monad.
 *
 * Parameterized by a Monad<F> instance for the base monad.
 *
 * @template F The base monad's brand
 * @template R The continuation result type
 * @implements Monad<Kind<Kind<ContTKind, F>, R>>
 */
final class ContTInstances implements Monad
{
    /**
     * @param Monad<F> $F The base monad instance
     */
    public function __construct(
        private readonly Monad $F,
    ) {
    }

    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        return ContT::fix($fa)->map($f);
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        return $this->flatMap($ff, fn(callable $f) => $this->map($fa, $f));
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) => $this->map($fb, fn(mixed $b) => $f($a, $b)));
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return ContT::pure($this->F, $a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return ContT::fix($fa)->flatMap($f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        // For ContT, tailRecM builds a CPS computation that uses the base monad's
        // tailRecM to iterate. When run with a continuation $k, we use
        // $F->tailRecM to loop: at each step we run the ContT from $f with $k,
        // and inspect the step value to decide whether to continue or stop.
        $F = $this->F;
        return ContT::of(function (callable $k) use ($F, $init, $f) {
            return $F->tailRecM($init, function (mixed $current) use ($F, $f, $k) {
                $contResult = ContT::fix($f($current));
                // Run the ContT with a continuation that wraps the step value
                // together with the result of continuing.
                // The step value is ['left', next] or ['right', done].
                return $contResult->run(function (mixed $stepValue) use ($F, $k) {
                    if (is_array($stepValue) && isset($stepValue[0])) {
                        if ($stepValue[0] === 'right') {
                            // Done: apply the real continuation and mark as done
                            return $F->map($k($stepValue[1]), fn(mixed $r) => ['right', $r]);
                        }
                        // Continue: return left with the next seed
                        return $F->pure(['left', $stepValue[1]]);
                    }
                    // Non-array: treat as done
                    return $F->map($k($stepValue), fn(mixed $r) => ['right', $r]);
                });
            });
        });
    }
}
