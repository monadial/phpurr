<?php

declare(strict_types=1);

namespace Phpurr\Cats\Free\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Free\Free;
use Phpurr\Cats\Free\FreeKind;

/**
 * Typeclass instances for Free: Monad.
 *
 * Free<F, _> forms a Monad for any functor F. All operations simply build up
 * the Free AST without needing the underlying Functor instance — interpretation
 * is deferred to foldMap.
 *
 * @implements Monad<FreeKind>
 */
final class FreeInstances implements Monad
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        return Free::fix($fa)->flatMap(fn(mixed $a) => Free::pure($f($a)));
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        return $this->flatMap($ff, fn(callable $f) => $this->map($fa, $f));
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) =>
            $this->map($fb, fn(mixed $b) => $f($a, $b))
        );
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return Free::pure($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return Free::fix($fa)->flatMap($f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        return $this->flatMap($f($init), function (mixed $either) use ($f): Kind {
            if (is_array($either) && isset($either[0])) {
                if ($either[0] === 'right') {
                    return Free::pure($either[1]);
                }
                return $this->tailRecM($either[1], $f);
            }
            return Free::pure($either);
        });
    }
}
