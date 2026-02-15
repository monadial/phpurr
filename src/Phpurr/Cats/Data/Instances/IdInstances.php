<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Bimonad;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\IdKind;

/**
 * Typeclass instances for Id: Bimonad (Monad + Comonad), Traverse.
 *
 * @implements Bimonad<IdKind>
 * @implements Traverse<IdKind>
 */
final class IdInstances implements Bimonad, Traverse
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        return Id::of($f(Id::fix($fa)->value));
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $f = Id::fix($ff)->value;
        return $this->map($fa, $f);
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        $a = Id::fix($fa)->value;
        $b = Id::fix($fb)->value;
        return Id::of($f($a, $b));
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return Id::of($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return $f(Id::fix($fa)->value);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        $current = $init;
        while (true) {
            $result = Id::fix($f($current));
            $inner = $result->value;
            if (is_array($inner) && isset($inner[0])) {
                if ($inner[0] === 'right') {
                    return Id::of($inner[1]);
                }
                $current = $inner[1];
            } else {
                return Id::of($inner);
            }
        }
    }

    // --- CoflatMap ---

    public function coflatMap(Kind $fa, callable $f): Kind
    {
        return Id::of($f($fa));
    }

    public function coflatten(Kind $fa): Kind
    {
        return Id::of($fa);
    }

    // --- Comonad ---

    public function extract(Kind $fa): mixed
    {
        return Id::fix($fa)->value;
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        return $f($b, Id::fix($fa)->value);
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        return $f(Id::fix($fa)->value, $lb);
    }

    // --- Traverse ---

    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind
    {
        return $applicative->map($f(Id::fix($fa)->value), fn(mixed $b) => Id::of($b));
    }

    public function sequence(Applicative $applicative, Kind $fga): Kind
    {
        return $this->traverse($applicative, $fga, fn(Kind $ga) => $ga);
    }
}
