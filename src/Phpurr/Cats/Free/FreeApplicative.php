<?php

declare(strict_types=1);

namespace Phpurr\Cats\Free;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Kernel\Monoid;

/**
 * Free applicative functor — turns any type constructor into an Applicative.
 *
 * Unlike Free (monad), FreeApplicative allows static analysis of programs:
 * you can inspect all effects before running them.
 *
 * Three cases (tagged union):
 * - pure: wraps a plain value A
 * - lift: wraps a single effect Kind<F, A>
 * - ap:   applicative application (FreeApplicative<F, A -> B> applied to FreeApplicative<F, A>)
 *
 * @template F The algebra functor brand
 * @template A The result type
 * @implements Kind<FreeApplicativeKind, A>
 */
final class FreeApplicative implements Kind, BrandAware
{
    private const TAG_PURE = 'pure';
    private const TAG_LIFT = 'lift';
    private const TAG_AP = 'ap';

    /**
     * @param string $tag   One of 'pure', 'lift', 'ap'
     * @param mixed  $value The wrapped value (A for pure, Kind<F,A> for lift, unused for ap)
     * @param ?self  $ff    The function side for ap (FreeApplicative<F, A -> B>)
     * @param ?self  $fx    The argument side for ap (FreeApplicative<F, A>)
     */
    private function __construct(
        private readonly string $tag,
        private readonly mixed $value,
        private readonly ?self $ff = null,
        private readonly ?self $fx = null,
    ) {
    }

    /**
     * @return class-string The brand class for FreeApplicative.
     */
    public static function brand(): string
    {
        return FreeApplicativeKind::class;
    }

    // --- Constructors ---

    /**
     * Lift a plain value into FreeApplicative (return / pure).
     *
     * @template F2
     * @template B
     * @param B $a
     * @return FreeApplicative<F2, B>
     */
    public static function pure(mixed $a): self
    {
        return new self(self::TAG_PURE, $a);
    }

    /**
     * Lift a single effect Kind<F, A> into FreeApplicative.
     *
     * @template F2
     * @template B
     * @param Kind<F2, B> $fa
     * @return FreeApplicative<F2, B>
     */
    public static function lift(Kind $fa): self
    {
        return new self(self::TAG_LIFT, $fa);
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
     * @return bool True if this is a Lift node.
     */
    public function isLift(): bool
    {
        return $this->tag === self::TAG_LIFT;
    }

    /**
     * @return bool True if this is an Ap node.
     */
    public function isAp(): bool
    {
        return $this->tag === self::TAG_AP;
    }

    // --- Core operations ---

    /**
     * Map a function over the result of this FreeApplicative computation.
     *
     * @template B
     * @param callable(A): B $f
     * @return FreeApplicative<F, B>
     */
    public function map(callable $f): self
    {
        return self::pure($f)->ap($this);
    }

    /**
     * Applicative application: apply this FreeApplicative<F, A -> B>
     * to a FreeApplicative<F, A>, producing FreeApplicative<F, B>.
     *
     * @template B
     * @param FreeApplicative<F, B> $fx The argument
     * @return FreeApplicative<F, mixed>
     */
    public function ap(self $fx): self
    {
        return new self(self::TAG_AP, null, $this, $fx);
    }

    /**
     * Combine two FreeApplicative values with a function.
     *
     * @template B
     * @template C
     * @param FreeApplicative<F, B> $fb
     * @param callable(A, B): C $f
     * @return FreeApplicative<F, C>
     */
    public function map2(self $fb, callable $f): self
    {
        return self::pure(fn(mixed $a) => fn(mixed $b) => $f($a, $b))
            ->ap($this)
            ->ap($fb);
    }

    // --- Interpretation ---

    /**
     * Interpret this FreeApplicative program into a target Applicative G,
     * using a natural transformation F ~> G.
     *
     * @template G
     * @param Applicative $G The target applicative instance
     * @param callable(Kind<F, mixed>): Kind<G, mixed> $nt Natural transformation F ~> G
     * @return Kind<G, A>
     */
    public function foldMap(Applicative $G, callable $nt): Kind
    {
        return match ($this->tag) {
            self::TAG_PURE => $G->pure($this->value),
            self::TAG_LIFT => $nt($this->value),
            self::TAG_AP => $G->ap(
                $this->ff->foldMap($G, $nt),
                $this->fx->foldMap($G, $nt),
            ),
        };
    }

    /**
     * Analyze the structure of this FreeApplicative without running effects.
     * Extracts information about each effect using a Monoid to combine results.
     *
     * @template M
     * @param Monoid $M The monoid for combining analysis results
     * @param callable(Kind<F, mixed>): M $f Extract info from each effect
     * @return M The combined analysis result
     */
    public function analyze(Monoid $M, callable $f): mixed
    {
        return match ($this->tag) {
            self::TAG_PURE => $M->empty(),
            self::TAG_LIFT => $f($this->value),
            self::TAG_AP => $M->combine(
                $this->ff->analyze($M, $f),
                $this->fx->analyze($M, $f),
            ),
        };
    }

    /**
     * Transform the algebra functor F into G via a natural transformation,
     * producing FreeApplicative<G, A>.
     *
     * @template G
     * @param callable(Kind<F, mixed>): Kind<G, mixed> $nt Natural transformation F ~> G
     * @return FreeApplicative<G, A>
     */
    public function compile(callable $nt): self
    {
        return match ($this->tag) {
            self::TAG_PURE => $this,
            self::TAG_LIFT => self::lift($nt($this->value)),
            self::TAG_AP => $this->ff->compile($nt)->ap($this->fx->compile($nt)),
        };
    }

    // --- Kind machinery ---

    /**
     * Safe downcast from Kind<FreeApplicativeKind, A> to FreeApplicative<F, A>.
     *
     * @template F2
     * @template B
     * @param Kind<FreeApplicativeKind, B> $kind
     * @return FreeApplicative<F2, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
