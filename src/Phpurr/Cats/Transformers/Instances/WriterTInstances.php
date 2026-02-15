<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Transformers\WriterT;
use Phpurr\Cats\Transformers\WriterTKind;

/**
 * Typeclass instances for WriterT<F, W, _>: Monad.
 *
 * Parameterized by a Monad<F> instance for the base monad,
 * a combine function for the log monoid, and the monoid empty value.
 *
 * @template F The base monad's brand
 * @template W The log/writer type
 * @implements Monad<Kind<Kind<WriterTKind, F>, W>>
 */
final class WriterTInstances implements Monad
{
    /**
     * @param Monad<F> $F The base monad instance
     * @param callable(W, W): W $combine The monoid combine operation
     * @param W $emptyW The monoid empty value
     */
    public function __construct(
        private readonly Monad $F,
        private readonly mixed $combine,
        private readonly mixed $emptyW,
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
        return WriterT::fix($fa)->map($this->F, $f);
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
        return WriterT::of($this->F->pure([$a, $this->emptyW]));
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return WriterT::fix($fa)->flatMap($this->F, $this->combine, $f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        $combine = $this->combine;
        $emptyW = $this->emptyW;

        return WriterT::of(
            $this->F->tailRecM([$init, $emptyW], function (array $state) use ($f, $combine) {
                [$current, $accW] = $state;
                $wt = WriterT::fix($f($current));
                return $this->F->map($wt->value(), function (array $pair) use ($accW, $combine) {
                    [$stepResult, $w] = $pair;
                    $newW = $combine($accW, $w);
                    if (is_array($stepResult) && isset($stepResult[0])) {
                        if ($stepResult[0] === 'right') {
                            return ['right', [$stepResult[1], $newW]];
                        }
                        return ['left', [$stepResult[1], $newW]];
                    }
                    return ['right', [$stepResult, $newW]];
                });
            }),
        );
    }
}
