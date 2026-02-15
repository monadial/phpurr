<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\Comonad;
use Phpurr\Cats\Core\SemigroupK;
use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\NonEmptyList;
use Phpurr\Cats\Data\NonEmptyListKind;

/**
 * Typeclass instances for NonEmptyList: Monad, Comonad, SemigroupK, Foldable.
 *
 * @implements Monad<NonEmptyListKind>
 * @implements Comonad<NonEmptyListKind>
 * @implements SemigroupK<NonEmptyListKind>
 * @implements Foldable<NonEmptyListKind>
 */
final class NonEmptyListInstances implements Monad, Comonad, SemigroupK, Foldable
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        $nel = NonEmptyList::fix($fa);
        $newHead = $f($nel->head());
        $newTail = array_map($f, $nel->tail());
        return NonEmptyList::fromHeadTail($newHead, $newTail);
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $nelF = NonEmptyList::fix($ff);
        $results = [];
        foreach ($nelF->toArray() as $f) {
            foreach (NonEmptyList::fix($fa)->toArray() as $a) {
                $results[] = $f($a);
            }
        }
        return NonEmptyList::fromHeadTail($results[0], array_slice($results, 1));
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->ap($this->map($fa, fn(mixed $a) => fn(mixed $b) => $f($a, $b)), $fb);
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return NonEmptyList::of($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        $nel = NonEmptyList::fix($fa);
        $all = $nel->toArray();
        /** @var NonEmptyList<mixed> $firstResult */
        $firstResult = NonEmptyList::fix($f($all[0]));
        $elements = $firstResult->toArray();

        for ($i = 1; $i < count($all); $i++) {
            $mapped = NonEmptyList::fix($f($all[$i]));
            $elements = [...$elements, ...$mapped->toArray()];
        }

        return NonEmptyList::fromHeadTail($elements[0], array_slice($elements, 1));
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
            $nel = NonEmptyList::fix($f($current));
            foreach ($nel->toArray() as $either) {
                if ($either instanceof Right) {
                    $results[] = $either->value;
                } elseif ($either instanceof Left) {
                    // Left means "continue with this value"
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

        return NonEmptyList::fromHeadTail($results[0], array_slice($results, 1));
    }

    // --- CoflatMap ---

    public function coflatMap(Kind $fa, callable $f): Kind
    {
        $nel = NonEmptyList::fix($fa);
        $all = $nel->toArray();
        $results = [];

        // Slide over suffixes: [a,b,c] -> [f([a,b,c]), f([b,c]), f([c])]
        for ($i = 0; $i < count($all); $i++) {
            $suffix = array_slice($all, $i);
            $suffixNel = NonEmptyList::fromHeadTail($suffix[0], array_slice($suffix, 1));
            $results[] = $f($suffixNel);
        }

        return NonEmptyList::fromHeadTail($results[0], array_slice($results, 1));
    }

    public function coflatten(Kind $fa): Kind
    {
        return $this->coflatMap($fa, fn(Kind $fa) => $fa);
    }

    // --- Comonad ---

    public function extract(Kind $fa): mixed
    {
        return NonEmptyList::fix($fa)->head();
    }

    // --- SemigroupK ---

    public function combineK(Kind $x, Kind $y): Kind
    {
        $nelX = NonEmptyList::fix($x);
        $nelY = NonEmptyList::fix($y);
        return $nelX->concat($nelY);
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        $nel = NonEmptyList::fix($fa);
        $result = $b;
        foreach ($nel->toArray() as $element) {
            $result = $f($result, $element);
        }
        return $result;
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        $nel = NonEmptyList::fix($fa);
        $all = $nel->toArray();
        $result = $lb;
        for ($i = count($all) - 1; $i >= 0; $i--) {
            $result = $f($all[$i], $result);
        }
        return $result;
    }
}
