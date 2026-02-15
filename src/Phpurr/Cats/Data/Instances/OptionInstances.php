<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Core\Alternative;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\OptionKind;
use Phpurr\Cats\Data\Eval_;

/**
 * Typeclass instances for Option: Monad, MonadError, Traverse, Alternative.
 *
 * @implements Monad<OptionKind>
 * @implements MonadError<OptionKind, \Phpurr\Cats\Data\None>
 * @implements Traverse<OptionKind>
 * @implements Alternative<OptionKind>
 */
final class OptionInstances implements Monad, MonadError, Traverse, Alternative
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => Option::some($f($a)),
            none: fn() => Option::none(),
        );
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $optF = Option::fix($ff);
        return $optF->match(
            some: fn(callable $f) => $this->map($fa, $f),
            none: fn() => Option::none(),
        );
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        $optA = Option::fix($fa);
        return $optA->match(
            some: fn(mixed $a) => Option::fix($this->map($fb, fn(mixed $b) => $f($a, $b))),
            none: fn() => Option::none(),
        );
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return Option::some($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => $f($a),
            none: fn() => Option::none(),
        );
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        $current = $init;
        while (true) {
            $result = Option::fix($f($current));
            if ($result instanceof None) {
                return Option::none();
            }
            /** @var Some $result */
            $either = $result->value;
            // Either is encoded as array: ['left' => value] or ['right' => value]
            // But since Either class exists, let's use a simpler approach:
            // $f returns Option<Either<A, B>> -- for now use match on the inner value
            // Actually, to keep it simple without Either dependency, use a callback approach:
            // The caller is expected to return Option<array{0: 'left'|'right', 1: mixed}>
            if (is_array($either) && isset($either[0])) {
                if ($either[0] === 'right') {
                    return Option::some($either[1]);
                }
                $current = $either[1];
            } else {
                return Option::some($either);
            }
        }
    }

    // --- MonadError ---

    public function raiseError(mixed $e): Kind
    {
        return Option::none();
    }

    public function handleErrorWith(Kind $fa, callable $f): Kind
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => Option::some($a),
            none: fn() => $f(None::instance()),
        );
    }

    public function handleError(Kind $fa, callable $f): Kind
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => Option::some($a),
            none: fn() => Option::some($f(None::instance())),
        );
    }

    public function attempt(Kind $fa): Kind
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => Option::some(['right' => $a]),
            none: fn() => Option::some(['left' => None::instance()]),
        );
    }

    public function ensure(Kind $fa, mixed $error, callable $predicate): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) => $predicate($a) ? Option::some($a) : Option::none());
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => $f($b, $a),
            none: fn() => $b,
        );
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => $f($a, $lb),
            none: fn() => $lb,
        );
    }

    // --- Traverse ---

    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind
    {
        $opt = Option::fix($fa);
        return $opt->match(
            some: fn(mixed $a) => $applicative->map($f($a), fn(mixed $b) => Option::some($b)),
            none: fn() => $applicative->pure(Option::none()),
        );
    }

    public function sequence(Applicative $applicative, Kind $fga): Kind
    {
        return $this->traverse($applicative, $fga, fn(Kind $ga) => $ga);
    }

    // --- SemigroupK ---

    public function combineK(Kind $x, Kind $y): Kind
    {
        $optX = Option::fix($x);
        return $optX->match(
            some: fn(mixed $a) => Option::some($a),
            none: fn() => $y,
        );
    }

    // --- MonoidK ---

    public function emptyK(): Kind
    {
        return Option::none();
    }
}
