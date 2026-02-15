<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Core\Bifunctor;
use Phpurr\Cats\Data\Validated;
use Phpurr\Cats\Data\Valid;
use Phpurr\Cats\Data\Invalid;
use Phpurr\Cats\Data\ValidatedKind;
use Phpurr\Cats\Kernel\Semigroup;

/**
 * Typeclass instances for Validated: Applicative (NOT Monad!), Traverse, Bifunctor.
 *
 * The Semigroup<E> is used to accumulate errors in ap().
 *
 * @template E
 * @implements Applicative<Kind<ValidatedKind, E>>
 * @implements Traverse<Kind<ValidatedKind, E>>
 * @implements Bifunctor<ValidatedKind>
 */
final class ValidatedInstances implements Applicative, Traverse, Bifunctor
{
    /**
     * @param Semigroup<E> $errorSemigroup
     */
    public function __construct(
        private readonly Semigroup $errorSemigroup,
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
        $v = Validated::fix($fa);
        return $v->match(
            fn(mixed $e) => Validated::invalid($e),
            fn(mixed $a) => Validated::valid($f($a)),
        );
    }

    // --- Apply ---
    // THIS IS THE KEY DIFFERENCE FROM EITHER:
    // When both sides are Invalid, errors are COMBINED using Semigroup

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $vf = Validated::fix($ff);
        $va = Validated::fix($fa);

        return $vf->match(
            invalid: fn(mixed $ef) => $va->match(
                invalid: fn(mixed $ea) => Validated::invalid($this->errorSemigroup->combine($ef, $ea)),
                valid: fn(mixed $_) => Validated::invalid($ef),
            ),
            valid: fn(callable $f) => $va->match(
                invalid: fn(mixed $ea) => Validated::invalid($ea),
                valid: fn(mixed $a) => Validated::valid($f($a)),
            ),
        );
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->ap($this->map($fa, fn(mixed $a) => fn(mixed $b) => $f($a, $b)), $fb);
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return Validated::valid($a);
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        $v = Validated::fix($fa);
        return $v->match(
            fn(mixed $_) => $b,
            fn(mixed $a) => $f($b, $a),
        );
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        $v = Validated::fix($fa);
        return $v->match(
            fn(mixed $_) => $lb,
            fn(mixed $a) => $f($a, $lb),
        );
    }

    // --- Traverse ---

    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind
    {
        $v = Validated::fix($fa);
        return $v->match(
            fn(mixed $e) => $applicative->pure(Validated::invalid($e)),
            fn(mixed $a) => $applicative->map($f($a), fn(mixed $b) => Validated::valid($b)),
        );
    }

    public function sequence(Applicative $applicative, Kind $fga): Kind
    {
        return $this->traverse($applicative, $fga, fn(Kind $ga) => $ga);
    }

    // --- Bifunctor ---

    public function bimap(Kind $fab, callable $f, callable $g): Kind
    {
        $v = Validated::fix($fab);
        return $v->match(
            fn(mixed $e) => Validated::invalid($f($e)),
            fn(mixed $a) => Validated::valid($g($a)),
        );
    }

    public function leftMap(Kind $fab, callable $f): Kind
    {
        $v = Validated::fix($fab);
        return $v->match(
            fn(mixed $e) => Validated::invalid($f($e)),
            fn(mixed $a) => Validated::valid($a),
        );
    }
}
