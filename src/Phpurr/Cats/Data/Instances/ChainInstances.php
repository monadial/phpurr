<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\Alternative;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Data\Chain;
use Phpurr\Cats\Data\ChainKind;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Right;

/**
 * Typeclass instances for Chain: Monad, Alternative, Traverse, Foldable.
 *
 * @implements Monad<ChainKind>
 * @implements Alternative<ChainKind>
 * @implements Traverse<ChainKind>
 */
final class ChainInstances implements Monad, Alternative, Traverse
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        $chain = Chain::fix($fa);
        return $chain->map($f);
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $chainF = Chain::fix($ff);
        $chainA = Chain::fix($fa);
        $fArray = $chainF->toArray();
        $aArray = $chainA->toArray();
        $results = [];
        foreach ($fArray as $f) {
            foreach ($aArray as $a) {
                $results[] = $f($a);
            }
        }
        return Chain::fromArray($results);
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->ap($this->map($fa, fn(mixed $a) => fn(mixed $b) => $f($a, $b)), $fb);
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return Chain::one($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        $chain = Chain::fix($fa);
        return $chain->flatMap(fn(mixed $a) => Chain::fix($f($a)));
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
            $chain = Chain::fix($f($current));
            foreach ($chain->toArray() as $either) {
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

        return Chain::fromArray($results);
    }

    // --- SemigroupK ---

    public function combineK(Kind $x, Kind $y): Kind
    {
        $chainX = Chain::fix($x);
        $chainY = Chain::fix($y);
        return $chainX->concat($chainY);
    }

    // --- MonoidK ---

    public function emptyK(): Kind
    {
        return Chain::empty();
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        $chain = Chain::fix($fa);
        $result = $b;
        foreach ($chain->toArray() as $element) {
            $result = $f($result, $element);
        }
        return $result;
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        $chain = Chain::fix($fa);
        $all = $chain->toArray();
        $result = $lb;
        for ($i = count($all) - 1; $i >= 0; $i--) {
            $result = $f($all[$i], $result);
        }
        return $result;
    }

    // --- Traverse ---

    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind
    {
        $chain = Chain::fix($fa);
        $all = $chain->toArray();

        if ($all === []) {
            return $applicative->pure(Chain::empty());
        }

        // Start with the first element
        $result = $applicative->map($f($all[0]), fn(mixed $b) => Chain::one($b));

        // Fold over the rest
        for ($i = 1; $i < count($all); $i++) {
            $fb = $f($all[$i]);
            $result = $applicative->map2($result, $fb, fn(Chain $acc, mixed $b) => $acc->append($b));
        }

        return $result;
    }

    public function sequence(Applicative $applicative, Kind $fga): Kind
    {
        return $this->traverse($applicative, $fga, fn(Kind $ga) => $ga);
    }
}
