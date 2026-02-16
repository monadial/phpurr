<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Free;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\IdKind;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Free\Cofree;
use Phpurr\Cats\Free\CofreeKind;
use Phpurr\Cats\Free\Instances\CofreeInstances;

final class CofreeTest extends TestCase
{
    private IdInstances $idF;

    protected function setUp(): void
    {
        $this->idF = new IdInstances();
    }

    // --- Construction ---

    public function testCreation(): void
    {
        $cf = Cofree::of(42, Id::of(null));
        $this->assertInstanceOf(Cofree::class, $cf);
    }

    public function testHead(): void
    {
        $cf = Cofree::of(42, Id::of(null));
        $this->assertSame(42, $cf->head());
    }

    public function testTail(): void
    {
        $innerTail = Id::of(null);
        $cf = Cofree::of(42, $innerTail);
        $this->assertSame($innerTail, $cf->tail());
    }

    // --- Kind / Brand ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Cofree::of(42, Id::of(null)));
    }

    public function testBrand(): void
    {
        $this->assertSame(CofreeKind::class, Cofree::brand());
    }

    public function testFix(): void
    {
        $cf = Cofree::of(42, Id::of(null));
        $fixed = Cofree::fix($cf);
        $this->assertInstanceOf(Cofree::class, $fixed);
        $this->assertSame(42, $fixed->head());
    }

    // --- Stream-like Cofree (Cofree<Id, A> is an infinite stream) ---

    public function testCofreeIdAsStream(): void
    {
        // Build a stream: 1, 2, 3 using Cofree<Id, int>
        $stream = Cofree::of(1, Id::of(
            Cofree::of(2, Id::of(
                Cofree::of(3, Id::of(null))
            ))
        ));

        $this->assertSame(1, $stream->head());

        $tail1 = Id::fix($stream->tail())->value;
        $this->assertInstanceOf(Cofree::class, $tail1);
        $this->assertSame(2, $tail1->head());

        $tail2 = Id::fix($tail1->tail())->value;
        $this->assertInstanceOf(Cofree::class, $tail2);
        $this->assertSame(3, $tail2->head());
    }

    // --- Cofree<Option, A> as a rose tree (each node has optional child) ---

    public function testCofreeOptionAsTree(): void
    {
        // A leaf node (no children)
        $leaf = Cofree::of('leaf', Option::none());
        $this->assertSame('leaf', $leaf->head());
        $this->assertInstanceOf(None::class, Option::fix($leaf->tail()));

        // A node with one child
        $node = Cofree::of('root', Option::some($leaf));
        $this->assertSame('root', $node->head());
        $child = Option::fix($node->tail());
        $this->assertInstanceOf(Some::class, $child);
    }

    // --- Comonad instance ---

    public function testExtract(): void
    {
        $inst = new CofreeInstances($this->idF);
        $cf = Cofree::of(42, Id::of(null));
        $this->assertSame(42, $inst->extract($cf));
    }

    public function testCoflatMap(): void
    {
        $inst = new CofreeInstances($this->idF);

        // Cofree<Id, int> with head=10, tail wrapping a Cofree with head=20
        $inner = Cofree::of(20, Id::of(null));
        $cf = Cofree::of(10, Id::of($inner));

        // coflatMap with a function that sums the head with its children
        $result = $inst->coflatMap($cf, fn(Kind $w) => Cofree::fix($w)->head() * 2);

        $resultCf = Cofree::fix($result);
        $this->assertSame(20, $resultCf->head()); // 10 * 2
    }

    // --- Functor instance ---

    public function testMap(): void
    {
        $inst = new CofreeInstances($this->idF);

        $inner = Cofree::of(20, Id::of(null));
        $cf = Cofree::of(10, Id::of($inner));

        $result = $inst->map($cf, fn(int $x) => $x * 3);
        $resultCf = Cofree::fix($result);

        $this->assertSame(30, $resultCf->head());

        // The mapped inner should also be transformed
        $innerResult = Id::fix($resultCf->tail())->value;
        $this->assertInstanceOf(Cofree::class, $innerResult);
        $this->assertSame(60, $innerResult->head());
    }

    public function testMapIdentityLaw(): void
    {
        $inst = new CofreeInstances($this->idF);
        $cf = Cofree::of(42, Id::of(null));

        $result = $inst->map($cf, fn($x) => $x);
        $this->assertSame(42, Cofree::fix($result)->head());
    }

    // --- mapBranchingFactor (compile for Cofree) ---

    public function testMapBranchingFactor(): void
    {
        // Transform Cofree<Id, int> to Cofree<Option, int>
        $cf = Cofree::of(42, Id::of(null));
        $nt = fn(Kind $idA) => Option::some(Id::fix($idA)->value);

        $compiled = $cf->mapBranchingFactor($nt);

        $this->assertSame(42, $compiled->head());
        $this->assertInstanceOf(Some::class, Option::fix($compiled->tail()));
    }

    // --- Comonad laws ---

    public function testComonadLeftIdentity(): void
    {
        // coflatMap(extract) === identity
        $inst = new CofreeInstances($this->idF);
        $cf = Cofree::of(42, Id::of(null));

        $result = $inst->coflatMap($cf, fn(Kind $w) => $inst->extract($w));
        $this->assertSame(42, Cofree::fix($result)->head());
    }

    public function testComonadRightIdentity(): void
    {
        // extract(coflatMap(f)) === f(w)
        $inst = new CofreeInstances($this->idF);
        $cf = Cofree::of(42, Id::of(null));
        $f = fn(Kind $w) => Cofree::fix($w)->head() * 2;

        $result = $inst->extract($inst->coflatMap($cf, $f));
        $this->assertSame(84, $result);
        $this->assertSame($f($cf), $result);
    }

    // --- Imap ---

    public function testImap(): void
    {
        $inst = new CofreeInstances($this->idF);
        $cf = Cofree::of(21, Id::of(null));

        $result = $inst->imap($cf, fn(int $x) => $x * 2, fn(int $x) => intdiv($x, 2));
        $this->assertSame(42, Cofree::fix($result)->head());
    }

    // --- Coflatten ---

    public function testCoflatten(): void
    {
        $inst = new CofreeInstances($this->idF);
        $cf = Cofree::of(42, Id::of(null));

        $result = $inst->coflatten($cf);
        $outer = Cofree::fix($result);
        // The head should be the original Cofree
        $inner = Cofree::fix($outer->head());
        $this->assertSame(42, $inner->head());
    }
}
