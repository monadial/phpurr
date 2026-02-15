<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\Comonad;
use Phpurr\Cats\Core\SemigroupK;
use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Data\Chain;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\NonEmptyChain;
use Phpurr\Cats\Data\NonEmptyChainKind;

/**
 * Typeclass instances for NonEmptyChain: Monad, Comonad, SemigroupK, Foldable.
 *
 * @implements Monad<NonEmptyChainKind>
 * @implements Comonad<NonEmptyChainKind>
 * @implements SemigroupK<NonEmptyChainKind>
 * @implements Foldable<NonEmptyChainKind>
 */
final class NonEmptyChainInstances implements Monad, Comonad, SemigroupK, Foldable
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        $nec = NonEmptyChain::fix($fa);
        return $nec->map($f);
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $necF = NonEmptyChain::fix($ff);
        $necA = NonEmptyChain::fix($fa);
        $results = [];
        foreach ($necF->toArray() as $f) {
            foreach ($necA->toArray() as $a) {
                $results[] = $f($a);
            }
        }
        return NonEmptyChain::fromArray($results);
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->ap($this->map($fa, fn(mixed $a) => fn(mixed $b) => $f($a, $b)), $fb);
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return NonEmptyChain::one($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        $nec = NonEmptyChain::fix($fa);
        return $nec->flatMap(fn(mixed $a) => NonEmptyChain::fix($f($a)));
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        $results = [];
        $stack = [$init];

        while ($stack !== []) {
            $current = array_shift($stack);
            $nec = NonEmptyChain::fix($f($current));
            foreach ($nec->toArray() as $either) {
                if ($either instanceof Right) {
                    $results[] = $either->value;
                } elseif ($either instanceof Left) {
                    $stack[] = $either->value;
                } elseif (is_array($either) && isset($either[0])) {
                    if ($either[0] === 'right') {
                        $results[] = $either[1];
                    } else {
                        $stack[] = $either[1];
                    }
                } else {
                    $results[] = $either;
                }
            }
        }

        return NonEmptyChain::fromArray($results);
    }

    // --- CoflatMap ---

    public function coflatMap(Kind $fa, callable $f): Kind
    {
        $nec = NonEmptyChain::fix($fa);
        $all = $nec->toArray();
        $results = [];

        // Slide over suffixes: [a,b,c] -> [f([a,b,c]), f([b,c]), f([c])]
        for ($i = 0; $i < count($all); $i++) {
            $suffix = array_slice($all, $i);
            $suffixNec = NonEmptyChain::fromArray($suffix);
            $results[] = $f($suffixNec);
        }

        return NonEmptyChain::fromArray($results);
    }

    public function coflatten(Kind $fa): Kind
    {
        return $this->coflatMap($fa, fn(Kind $fa) => $fa);
    }

    // --- Comonad ---

    public function extract(Kind $fa): mixed
    {
        return NonEmptyChain::fix($fa)->head();
    }

    // --- SemigroupK ---

    public function combineK(Kind $x, Kind $y): Kind
    {
        $necX = NonEmptyChain::fix($x);
        $necY = NonEmptyChain::fix($y);
        return $necX->concat($necY);
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        $nec = NonEmptyChain::fix($fa);
        $result = $b;
        foreach ($nec->toArray() as $element) {
            $result = $f($result, $element);
        }
        return $result;
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        $nec = NonEmptyChain::fix($fa);
        $all = $nec->toArray();
        $result = $lb;
        for ($i = count($all) - 1; $i >= 0; $i--) {
            $result = $f($all[$i], $result);
        }
        return $result;
    }
}
