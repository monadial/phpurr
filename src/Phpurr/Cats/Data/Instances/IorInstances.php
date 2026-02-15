<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Core\Bifunctor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Ior;
use Phpurr\Cats\Data\IorLeft;
use Phpurr\Cats\Data\IorRight;
use Phpurr\Cats\Data\IorBoth;
use Phpurr\Cats\Data\IorKind;
use Phpurr\Cats\Kernel\Semigroup;

/**
 * Typeclass instances for Ior<A, _>: Monad (right-biased), Traverse, Bifunctor.
 *
 * Right-biased: map/flatMap operate on the right value.
 * FlatMap combines left values using Semigroup when Both.
 *
 * @template A The fixed left type
 * @implements Monad<Kind<IorKind, A>>
 * @implements Traverse<Kind<IorKind, A>>
 * @implements Bifunctor<IorKind>
 */
final class IorInstances implements Monad, Traverse, Bifunctor
{
    /**
     * @param Semigroup<A> $semigroup
     */
    public function __construct(
        private readonly Semigroup $semigroup,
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
        $ior = Ior::fix($fa);
        return $ior->match(
            left: fn(mixed $a) => Ior::left($a),
            right: fn(mixed $b) => Ior::right($f($b)),
            both: fn(mixed $a, mixed $b) => Ior::both($a, $f($b)),
        );
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $iorF = Ior::fix($ff);
        $iorA = Ior::fix($fa);
        return $iorF->match(
            left: fn(mixed $a) => $iorA->match(
                left: fn(mixed $a2) => Ior::left($this->semigroup->combine($a, $a2)),
                right: fn(mixed $_) => Ior::left($a),
                both: fn(mixed $a2, mixed $_) => Ior::left($this->semigroup->combine($a, $a2)),
            ),
            right: fn(callable $f) => $this->map($fa, $f),
            both: fn(mixed $a, callable $f) => $iorA->match(
                left: fn(mixed $a2) => Ior::left($this->semigroup->combine($a, $a2)),
                right: fn(mixed $b) => Ior::both($a, $f($b)),
                both: fn(mixed $a2, mixed $b) => Ior::both($this->semigroup->combine($a, $a2), $f($b)),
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
        return Ior::right($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        $ior = Ior::fix($fa);
        return $ior->match(
            left: fn(mixed $a) => Ior::left($a),
            right: fn(mixed $b) => $f($b),
            both: fn(mixed $a, mixed $b) => Ior::fix($f($b))->match(
                left: fn(mixed $a2) => Ior::left($this->semigroup->combine($a, $a2)),
                right: fn(mixed $b2) => Ior::both($a, $b2),
                both: fn(mixed $a2, mixed $b2) => Ior::both($this->semigroup->combine($a, $a2), $b2),
            ),
        );
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        $current = $init;
        /** @var A|null $accLeft */
        $accLeft = null;
        while (true) {
            $result = Ior::fix($f($current));
            if ($result instanceof IorLeft) {
                return $accLeft !== null
                    ? Ior::left($this->semigroup->combine($accLeft, $result->value))
                    : Ior::left($result->value);
            }

            $rightValue = $result instanceof IorRight ? $result->value : $result->right;

            if ($result instanceof IorBoth) {
                $accLeft = $accLeft !== null
                    ? $this->semigroup->combine($accLeft, $result->left)
                    : $result->left;
            }

            if (is_array($rightValue) && isset($rightValue[0])) {
                if ($rightValue[0] === 'right') {
                    return $accLeft !== null
                        ? Ior::both($accLeft, $rightValue[1])
                        : Ior::right($rightValue[1]);
                }
                $current = $rightValue[1];
            } else {
                return $accLeft !== null
                    ? Ior::both($accLeft, $rightValue)
                    : Ior::right($rightValue);
            }
        }
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        $ior = Ior::fix($fa);
        return $ior->match(
            left: fn(mixed $_) => $b,
            right: fn(mixed $a) => $f($b, $a),
            both: fn(mixed $_, mixed $a) => $f($b, $a),
        );
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        $ior = Ior::fix($fa);
        return $ior->match(
            left: fn(mixed $_) => $lb,
            right: fn(mixed $a) => $f($a, $lb),
            both: fn(mixed $_, mixed $a) => $f($a, $lb),
        );
    }

    // --- Traverse ---

    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind
    {
        $ior = Ior::fix($fa);
        return $ior->match(
            left: fn(mixed $a) => $applicative->pure(Ior::left($a)),
            right: fn(mixed $b) => $applicative->map($f($b), fn(mixed $b2) => Ior::right($b2)),
            both: fn(mixed $a, mixed $b) => $applicative->map($f($b), fn(mixed $b2) => Ior::both($a, $b2)),
        );
    }

    public function sequence(Applicative $applicative, Kind $fga): Kind
    {
        return $this->traverse($applicative, $fga, fn(Kind $ga) => $ga);
    }

    // --- Bifunctor ---

    public function bimap(Kind $fab, callable $f, callable $g): Kind
    {
        $ior = Ior::fix($fab);
        return $ior->match(
            left: fn(mixed $a) => Ior::left($f($a)),
            right: fn(mixed $b) => Ior::right($g($b)),
            both: fn(mixed $a, mixed $b) => Ior::both($f($a), $g($b)),
        );
    }

    public function leftMap(Kind $fab, callable $f): Kind
    {
        $ior = Ior::fix($fab);
        return $ior->match(
            left: fn(mixed $a) => Ior::left($f($a)),
            right: fn(mixed $b) => Ior::right($b),
            both: fn(mixed $a, mixed $b) => Ior::both($f($a), $b),
        );
    }
}
