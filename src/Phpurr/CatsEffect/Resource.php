<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * Resource — safe acquisition and release of resources with bracket semantics.
 *
 * Builds a tagged-union AST that is interpreted by `use()`.
 *
 * @template A The resource type
 * @implements Kind<ResourceKind, A>
 */
final class Resource implements Kind, BrandAware
{
    private const TAG_MAKE = 'make';
    private const TAG_EVAL = 'eval';
    private const TAG_PURE = 'pure';
    private const TAG_FLAT_MAP = 'flatMap';

    private function __construct(
        private readonly string $tag,
        private readonly mixed $value = null,
        private readonly mixed $fn = null,
        private readonly ?self $source = null,
    ) {
    }

    public static function brand(): string
    {
        return ResourceKind::class;
    }

    // --- Constructors ---

    /**
     * Acquire a resource and register its release.
     *
     * @template B
     * @param IO<B> $acquire
     * @param callable(B): IO<mixed> $release
     * @return Resource<B>
     */
    public static function make(IO $acquire, callable $release): self
    {
        return new self(self::TAG_MAKE, $acquire, $release);
    }

    /**
     * Lift an IO into Resource with no release.
     *
     * @template B
     * @param IO<B> $io
     * @return Resource<B>
     */
    public static function eval(IO $io): self
    {
        return new self(self::TAG_EVAL, $io);
    }

    /**
     * Lift a pure value into Resource.
     *
     * @template B
     * @param B $a
     * @return Resource<B>
     */
    public static function pure(mixed $a): self
    {
        return new self(self::TAG_PURE, $a);
    }

    // --- Instance methods ---

    /**
     * @template B
     * @param callable(A): B $f
     * @return Resource<B>
     */
    public function map(callable $f): self
    {
        return $this->flatMap(fn($a) => self::pure($f($a)));
    }

    /**
     * @template B
     * @param callable(A): Resource<B> $f
     * @return Resource<B>
     */
    public function flatMap(callable $f): self
    {
        return new self(self::TAG_FLAT_MAP, null, $f, $this);
    }

    /**
     * Use the resource: acquire, run the body, then release.
     * Guarantees release on success, error, or cancel.
     *
     * @template B
     * @param callable(A): IO<B> $body
     * @return IO<B>
     */
    public function use(callable $body): IO
    {
        return $this->allocated()->flatMap(function (array $pair) use ($body) {
            [$value, $finalizer] = $pair;
            return $body($value)->guarantee($finalizer);
        });
    }

    /**
     * Run an IO within the resource scope, ignoring the resource value.
     *
     * @template B
     * @param IO<B> $io
     * @return IO<B>
     */
    public function surround(IO $io): IO
    {
        return $this->use(fn() => $io);
    }

    /**
     * Return the resource value and a finalizer IO.
     * The caller is responsible for running the finalizer.
     *
     * @return IO<array{A, IO<mixed>}>
     */
    public function allocated(): IO
    {
        return $this->compile(IO::unit());
    }

    /**
     * Add a finalizer that runs when the resource is released.
     *
     * @param IO<mixed> $finalizer
     * @return Resource<A>
     */
    public function onFinalize(IO $finalizer): self
    {
        return self::make(
            $this->allocated()->map(fn($pair) => $pair),
            function (array $pair) use ($finalizer) {
                [$value, $innerFinalizer] = $pair;
                return $innerFinalizer->flatMap(fn() => $finalizer);
            }
        )->map(fn($pair) => $pair[0]);
    }

    // --- Interpretation ---

    /**
     * Compile the Resource tree into an IO that produces [value, finalizer].
     *
     * @param IO<mixed> $outerFinalizer Accumulated finalizers from outer resources
     * @return IO<array{mixed, IO<mixed>}>
     */
    private function compile(IO $outerFinalizer): IO
    {
        return match ($this->tag) {
            self::TAG_PURE => IO::pure([$this->value, $outerFinalizer]),

            self::TAG_EVAL => $this->value->map(fn($a) => [$a, $outerFinalizer]),

            self::TAG_MAKE => $this->value->map(function ($a) use ($outerFinalizer) {
                $release = ($this->fn)($a);
                $combinedFinalizer = $release->flatMap(fn() => $outerFinalizer);
                return [$a, $combinedFinalizer];
            }),

            self::TAG_FLAT_MAP => $this->source->compile($outerFinalizer)->flatMap(
                function (array $pair) {
                    [$a, $accFinalizer] = $pair;
                    $next = ($this->fn)($a);
                    return $next->compile($accFinalizer);
                }
            ),

            default => throw new \LogicException("Unknown Resource tag: {$this->tag}"),
        };
    }

    // --- Kind machinery ---

    /**
     * @template B
     * @param Kind<ResourceKind, B> $kind
     * @return Resource<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
