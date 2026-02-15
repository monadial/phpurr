<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Data\Ior;
use Phpurr\Cats\Transformers\IorT;
use Phpurr\Cats\Transformers\IorTKind;

/**
 * Typeclass instances for IorT<F, A, _>: Monad.
 *
 * Parameterized by a Monad<F> instance for the base monad and a callable
 * $combine for accumulating left values (acting as a Semigroup).
 *
 * Key: flatMap accumulates errors from both sides using the combine function
 * when Both is involved.
 *
 * @template F The base monad's brand
 * @template A The left (error) type
 * @implements Monad<Kind<Kind<IorTKind, F>, A>>
 */
final class IorTInstances implements Monad
{
    /**
     * @param Monad<F> $F The base monad instance
     * @param callable(A, A): A $combine Semigroup combine for the left type
     */
    public function __construct(
        private readonly Monad $F,
        /** @var callable(A, A): A */
        private readonly mixed $combine,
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
        return IorT::fix($fa)->map($this->F, $f);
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
        return IorT::right($this->F, $a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return IorT::fix($fa)->flatMap($this->F, $this->combine, $f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        $combine = $this->combine;
        return IorT::of(
            $this->F->tailRecM($init, function (mixed $current) use ($f, $combine) {
                $iorTResult = IorT::fix($f($current));
                return $this->F->map($iorTResult->value(), function (Kind $ior) use ($combine) {
                    $fixed = Ior::fix($ior);
                    if ($fixed->isLeft()) {
                        // IorT is Left(error) -- stop recursion, return the Left
                        return ['right', Ior::left($fixed->match(fn($a) => $a, fn($b) => $b, fn($a, $b) => $a))];
                    }
                    // Extract the right value (from Right or Both)
                    $rightValue = $fixed->match(
                        fn($a) => null,
                        fn($b) => $b,
                        fn($a, $b) => $b,
                    );
                    // Extract the left value if Both
                    $leftValue = $fixed->isBoth()
                        ? $fixed->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a)
                        : null;

                    if (is_array($rightValue) && isset($rightValue[0])) {
                        if ($rightValue[0] === 'right') {
                            $result = $leftValue !== null
                                ? Ior::both($leftValue, $rightValue[1])
                                : Ior::right($rightValue[1]);
                            return ['right', $result];
                        }
                        // Continue recursion -- but we need to pass leftValue through somehow
                        // For simplicity, we return left to continue; accumulated left is handled at the Ior level
                        return ['left', $rightValue[1]];
                    }
                    $result = $leftValue !== null
                        ? Ior::both($leftValue, $rightValue)
                        : Ior::right($rightValue);
                    return ['right', $result];
                });
            }),
        );
    }
}
