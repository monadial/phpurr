<?php

declare(strict_types=1);

use Phpurr\Cats\Core\Kind;

/**
 * Tagless final algebra for a money ledger.
 *
 * All methods return Kind<F, A> — a pure description of the operation,
 * decoupled from any concrete effect type. The production implementation
 * uses IO; tests could use Id or Option.
 *
 * @template F The effect type constructor
 */
interface LedgerAlgebra
{
    /** @return Kind<F, null> */
    public function initSchema(): Kind;

    /** @return Kind<F, array{id: int, description: string, amount: string, created_at: string}> */
    public function addEntry(string $description, float $amount): Kind;

    /** @return Kind<F, list<array{id: int, description: string, amount: string, created_at: string}>> */
    public function getEntries(int $limit = 100): Kind;

    /** @return Kind<F, array{balance: string}> */
    public function getBalance(): Kind;
}
