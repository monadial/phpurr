<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\CatsEffect\Resource;

/**
 * Monad instance for Resource.
 *
 * @implements Monad<ResourceKind>
 */
final class ResourceInstances implements Monad
{
    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    public function map(Kind $fa, callable $f): Kind
    {
        return Resource::fix($fa)->map($f);
    }

    public function ap(Kind $ff, Kind $fa): Kind
    {
        return $this->flatMap($ff, fn(callable $f) => $this->map($fa, $f));
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) => $this->map($fb, fn(mixed $b) => $f($a, $b)));
    }

    public function pure(mixed $a): Kind
    {
        return Resource::pure($a);
    }

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return Resource::fix($fa)->flatMap($f);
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
                    return Resource::pure($either[1]);
                }
                return $this->tailRecM($either[1], $f);
            }
            return Resource::pure($either);
        });
    }
}
