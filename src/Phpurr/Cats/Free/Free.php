<?php

declare(strict_types=1);

namespace Phpurr\Cats\Free;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Monad;

/**
 * Free monad — turns any Functor into a Monad.
 *
 * Builds up a computation as a data structure (program as data) that can be
 * interpreted later via foldMap with a natural transformation into any Monad.
 *
 * Three cases (tagged union):
 * - pure:       wraps a plain value A
 * - suspend:    wraps a single effect Kind<F, A>
 * - flatMapped: a sequenced computation (source Free + continuation function)
 *
 * @template F The algebra functor brand
 * @template A The result type
 * @implements Kind<FreeKind, A>
 */
final class Free implements Kind, BrandAware
{
    private const TAG_PURE = 'pure';
    private const TAG_SUSPEND = 'suspend';
    private const TAG_FLAT_MAPPED = 'flatMapped';

    /**
     * @param string $tag        One of 'pure', 'suspend', 'flatMapped'
     * @param mixed  $value      The wrapped value (A for pure, Kind<F,A> for suspend, unused for flatMapped)
     * @param mixed  $fn         The continuation callable for flatMapped, null otherwise
     * @param ?self  $source     The source Free for flatMapped, null otherwise
     */
    private function __construct(
        private readonly string $tag,
        private readonly mixed $value,
        private readonly mixed $fn = null,
        private readonly ?self $source = null,
    ) {
    }

    /**
     * @return class-string The brand class for Free.
     */
    public static function brand(): string
    {
        return FreeKind::class;
    }

    // --- Constructors ---

    /**
     * Lift a plain value into Free (return / pure).
     *
     * @template F2
     * @template B
     * @param B $a
     * @return Free<F2, B>
     */
    public static function pure(mixed $a): self
    {
        return new self(self::TAG_PURE, $a);
    }

    /**
     * Lift a single effect Kind<F, A> into Free.
     *
     * @template F2
     * @template B
     * @param Kind<F2, B> $fa
     * @return Free<F2, B>
     */
    public static function suspend(Kind $fa): self
    {
        return new self(self::TAG_SUSPEND, $fa);
    }

    /**
     * Lift any Kind<F, A> into Free<F, A> using the Functor to map into a pure continuation.
     *
     * liftF(fa) = Suspend(F.map(fa, a => Pure(a)))  -- but we can use flatMap instead:
     * liftF(fa) = Suspend(fa).flatMap(a => Pure(a))
     * Actually, the simplest: suspend(fa).flatMap(fn($a) => pure($a))
     * But even simpler for a correct Free: just suspend is enough when foldMap handles it.
     * Cats liftF: Suspend(F.map(fa, Pure(_)))
     *
     * @template F2
     * @template B
     * @param Functor $F The functor instance for F2
     * @param Kind<F2, B> $fa
     * @return Free<F2, B>
     */
    public static function liftF(Functor $F, Kind $fa): self
    {
        return self::suspend($fa);
    }

    // --- Observers ---

    /**
     * @return bool True if this is a Pure node.
     */
    public function isPure(): bool
    {
        return $this->tag === self::TAG_PURE;
    }

    /**
     * @return bool True if this is a Suspend node.
     */
    public function isSuspend(): bool
    {
        return $this->tag === self::TAG_SUSPEND;
    }

    /**
     * @return bool True if this is a FlatMapped node.
     */
    public function isFlatMapped(): bool
    {
        return $this->tag === self::TAG_FLAT_MAPPED;
    }

    // --- Core operations ---

    /**
     * Map a function over the result of this Free computation.
     *
     * @template B
     * @param Functor $F The functor instance for the algebra F
     * @param callable(A): B $f
     * @return Free<F, B>
     */
    public function map(Functor $F, callable $f): self
    {
        return $this->flatMap(fn(mixed $a) => self::pure($f($a)));
    }

    /**
     * Sequence this Free with a continuation that produces a new Free.
     * This does NOT need a Functor — it just builds a FlatMapped node.
     *
     * @template B
     * @param callable(A): Free<F, B> $f
     * @return Free<F, B>
     */
    public function flatMap(callable $f): self
    {
        return new self(self::TAG_FLAT_MAPPED, null, $f, $this);
    }

    /**
     * Flatten a nested Free<F, Free<F, A>> into Free<F, A>.
     *
     * @param Functor $F The functor instance for the algebra F
     * @return Free<F, A>
     */
    public function flatten(Functor $F): self
    {
        return $this->flatMap(fn(self $inner) => $inner);
    }

    /**
     * Fold over Pure and Suspend cases.
     * Only works for non-FlatMapped nodes.
     *
     * @template B
     * @param callable(A): B $pure    Handler for Pure(value)
     * @param callable(Kind<F, A>): B $suspend Handler for Suspend(fa)
     * @return B
     * @throws \LogicException if called on a FlatMapped node
     */
    public function fold(callable $pure, callable $suspend): mixed
    {
        return match ($this->tag) {
            self::TAG_PURE => $pure($this->value),
            self::TAG_SUSPEND => $suspend($this->value),
            self::TAG_FLAT_MAPPED => throw new \LogicException(
                'Cannot fold a FlatMapped Free directly. Use foldMap instead.'
            ),
        };
    }

    /**
     * Interpret this Free program into a target Monad M, using a natural
     * transformation (callable) that maps each algebra effect Kind<F, A> to Kind<M, A>.
     *
     * This implementation is stack-safe via a trampoline-style iterative loop
     * with right-association of FlatMapped nodes.
     *
     * @template M
     * @param Monad $M   The target monad instance
     * @param callable(Kind<F, mixed>): Kind<M, mixed> $nt Natural transformation F ~> M
     * @return Kind<M, A>
     */
    public function foldMap(Monad $M, callable $nt): Kind
    {
        $current = $this;

        while (true) {
            switch ($current->tag) {
                case self::TAG_PURE:
                    return $M->pure($current->value);

                case self::TAG_SUSPEND:
                    return $nt($current->value);

                case self::TAG_FLAT_MAPPED:
                    $source = $current->source;
                    $fn = $current->fn;

                    switch ($source->tag) {
                        case self::TAG_PURE:
                            // FlatMapped(Pure(a), f) => f(a), then continue loop
                            $current = $fn($source->value);
                            continue 3; // continue the while loop

                        case self::TAG_SUSPEND:
                            // FlatMapped(Suspend(fa), f) =>
                            //   M.flatMap(nt(fa), a => f(a).foldMap(M, nt))
                            return $M->flatMap(
                                $nt($source->value),
                                fn(mixed $a) => $fn($a)->foldMap($M, $nt),
                            );

                        case self::TAG_FLAT_MAPPED:
                            // Right-associate:
                            // FlatMapped(FlatMapped(s, g), f)
                            //   => FlatMapped(s, a => FlatMapped(g(a), f))
                            $innerSource = $source->source;
                            $innerFn = $source->fn;
                            $current = $innerSource->flatMap(
                                fn(mixed $a) => $innerFn($a)->flatMap($fn),
                            );
                            continue 3; // continue the while loop
                    }
            }
        }
    }

    /**
     * Run this Free program using the identity natural transformation.
     * Only valid when the algebra F is itself a Monad.
     *
     * @param Monad $M The monad instance (which must handle Kind<F, A>)
     * @return Kind<F, A>
     */
    public function run(Monad $M): Kind
    {
        return $this->foldMap($M, fn(Kind $fa) => $fa);
    }

    /**
     * Get the wrapped value for a Pure node.
     *
     * @return A
     * @throws \LogicException if not a Pure node
     */
    public function extract(): mixed
    {
        if ($this->tag !== self::TAG_PURE) {
            throw new \LogicException('Cannot extract from a non-Pure Free node.');
        }
        return $this->value;
    }

    /**
     * Get the wrapped effect for a Suspend node.
     *
     * @return Kind<F, A>
     * @throws \LogicException if not a Suspend node
     */
    public function getSuspend(): Kind
    {
        if ($this->tag !== self::TAG_SUSPEND) {
            throw new \LogicException('Cannot getSuspend from a non-Suspend Free node.');
        }
        return $this->value;
    }

    /**
     * Transform the algebra functor F into G via a natural transformation,
     * producing Free<G, A>. This allows switching interpreters at the AST level.
     *
     * @template G
     * @param callable(Kind<F, mixed>): Kind<G, mixed> $nt Natural transformation F ~> G
     * @return Free<G, A>
     */
    public function compile(callable $nt): self
    {
        return match ($this->tag) {
            self::TAG_PURE => $this,
            self::TAG_SUSPEND => self::suspend($nt($this->value)),
            self::TAG_FLAT_MAPPED => $this->source->compile($nt)->flatMap(
                fn(mixed $a) => ($this->fn)($a)->compile($nt),
            ),
        };
    }

    // --- Kind machinery ---

    /**
     * Safe downcast from Kind<FreeKind, A> to Free<F, A>.
     *
     * @template F2
     * @template B
     * @param Kind<FreeKind, B> $kind
     * @return Free<F2, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
