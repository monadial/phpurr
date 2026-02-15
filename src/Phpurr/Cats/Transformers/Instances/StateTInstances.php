<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Transformers\StateT;
use Phpurr\Cats\Transformers\StateTKind;

/**
 * Typeclass instances for StateT<F, S, _>: Monad.
 *
 * Parameterized by a Monad<F> instance for the base monad.
 *
 * @template F The base monad's brand
 * @template S The state type
 * @implements Monad<Kind<Kind<StateTKind, F>, S>>
 */
final class StateTInstances implements Monad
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
        return StateT::fix($fa)->map($this->F, $f);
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
        return StateT::pure($this->F, $a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return StateT::fix($fa)->flatMap($this->F, $f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        // Stack-safe monadic recursion for StateT.
        // $f returns StateT<F, S, Either<A, B>> where the convention is:
        //   ['left', value] to continue, ['right', value] to stop.
        // We thread state through each iteration using the base monad's tailRecM.
        return StateT::of(function (mixed $s) use ($init, $f) {
            return $this->F->tailRecM(
                [$init, $s],
                function (array $pair) use ($f) {
                    [$current, $currentState] = $pair;
                    $stResult = StateT::fix($f($current));
                    return $this->F->map(
                        $stResult->run($currentState),
                        function (array $resultPair) {
                            [$stepValue, $newState] = $resultPair;
                            if (is_array($stepValue) && isset($stepValue[0])) {
                                if ($stepValue[0] === 'right') {
                                    return ['right', [$stepValue[1], $newState]];
                                }
                                return ['left', [$stepValue[1], $newState]];
                            }
                            return ['right', [$stepValue, $newState]];
                        },
                    );
                },
            );
        });
    }
}
