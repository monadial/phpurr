<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Transformers\OptionT;
use Phpurr\Cats\Transformers\OptionTKind;

/**
 * Typeclass instances for OptionT<F, _>: Monad, MonadError.
 *
 * Parameterized by a Monad<F> instance for the base monad.
 * The error type is null (representing the "None" case).
 *
 * @template F The base monad's brand
 * @implements Monad<Kind<OptionTKind, F>>
 * @implements MonadError<Kind<OptionTKind, F>, null>
 */
final class OptionTInstances implements Monad, MonadError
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
        return OptionT::fix($fa)->map($this->F, $f);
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
        return OptionT::some($this->F, $a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return OptionT::fix($fa)->flatMap($this->F, $f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        // Stack-safe monadic recursion for OptionT
        // $f returns OptionT<F, Either<A, B>> where Left means continue and Right means done
        // We use the convention: ['left', value] to continue, ['right', value] to stop
        return OptionT::of(
            $this->F->tailRecM($init, function (mixed $current) use ($f) {
                $otResult = OptionT::fix($f($current));
                return $this->F->map($otResult->value(), function (Kind $option) {
                    $opt = Option::fix($option);
                    if ($opt->isEmpty()) {
                        // OptionT is None — stop recursion, return None
                        return ['right', Option::none()];
                    }
                    // OptionT is Some(inner) — inner is the tailRecM step value
                    $inner = $opt->getOrElse(null);
                    if (is_array($inner) && isset($inner[0])) {
                        if ($inner[0] === 'right') {
                            return ['right', Option::some($inner[1])];
                        }
                        return ['left', $inner[1]];
                    }
                    return ['right', Option::some($inner)];
                });
            }),
        );
    }

    // --- MonadError ---

    public function raiseError(mixed $e): Kind
    {
        return OptionT::none($this->F);
    }

    public function handleErrorWith(Kind $fa, callable $f): Kind
    {
        $ot = OptionT::fix($fa);
        return OptionT::of(
            $this->F->flatMap($ot->value(), function (Kind $option) use ($f) {
                $opt = Option::fix($option);
                if ($opt->isEmpty()) {
                    return OptionT::fix($f(null))->value();
                }
                return $this->F->pure($opt);
            }),
        );
    }

    public function handleError(Kind $fa, callable $f): Kind
    {
        return $this->handleErrorWith($fa, fn(mixed $e) => OptionT::some($this->F, $f($e)));
    }

    public function attempt(Kind $fa): Kind
    {
        $ot = OptionT::fix($fa);
        return OptionT::of(
            $this->F->map($ot->value(), function (Kind $option) {
                $opt = Option::fix($option);
                // Convert Option<A> to Option<Either<null, A>>
                // Some(a) -> Some(Right(a)), None -> Some(Right(None))
                // Actually: attempt wraps everything in Right so the "error" is caught
                // For OptionT, both Some and None become Some(Right(...))
                return Option::some($opt->match(
                    fn(mixed $a) => Either::right($a),
                    fn() => Either::left(null),
                ));
            }),
        );
    }

    public function ensure(Kind $fa, mixed $error, callable $predicate): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) => $predicate($a)
            ? OptionT::some($this->F, $a)
            : OptionT::none($this->F));
    }
}
