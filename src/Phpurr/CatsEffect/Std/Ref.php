<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Std;

use Phpurr\CatsEffect\IO;

/**
 * Atomic mutable reference for use in IO.
 *
 * @template A
 */
final class Ref
{
    /** @var A */
    private mixed $value;

    private function __construct(mixed $initial)
    {
        $this->value = $initial;
    }

    /**
     * @template B
     * @param B $initial
     * @return IO<Ref<B>>
     */
    public static function of(mixed $initial): IO
    {
        return IO::delay(fn() => new self($initial));
    }

    /**
     * @return IO<A>
     */
    public function get(): IO
    {
        return IO::delay(fn() => $this->value);
    }

    /**
     * @param A $a
     * @return IO<null>
     */
    public function set(mixed $a): IO
    {
        return IO::delay(function () use ($a) { $this->value = $a; });
    }

    /**
     * @param callable(A): A $f
     * @return IO<null>
     */
    public function update(callable $f): IO
    {
        return IO::delay(function () use ($f) { $this->value = $f($this->value); });
    }

    /**
     * @template B
     * @param callable(A): array{A, B} $f
     * @return IO<B>
     */
    public function modify(callable $f): IO
    {
        return IO::delay(function () use ($f) {
            [$newValue, $result] = $f($this->value);
            $this->value = $newValue;
            return $result;
        });
    }

    /**
     * @param A $a
     * @return IO<A>
     */
    public function getAndSet(mixed $a): IO
    {
        return IO::delay(function () use ($a) {
            $old = $this->value;
            $this->value = $a;
            return $old;
        });
    }

    /**
     * @param callable(A): A $f
     * @return IO<A>
     */
    public function getAndUpdate(callable $f): IO
    {
        return IO::delay(function () use ($f) {
            $old = $this->value;
            $this->value = $f($old);
            return $old;
        });
    }

    /**
     * @param callable(A): A $f
     * @return IO<A>
     */
    public function updateAndGet(callable $f): IO
    {
        return IO::delay(function () use ($f) {
            $this->value = $f($this->value);
            return $this->value;
        });
    }
}
