<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Core;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\MonadError;

/**
 * A MonadError that supports cancelation.
 *
 * @template F
 * @template E
 * @extends MonadError<F, E>
 */
interface MonadCancel extends MonadError
{
    /** @return Kind<F, never> */
    public function canceled(): Kind;

    /** @return Kind<F, A> */
    public function onCancel(Kind $fa, Kind $fin): Kind;

    /** @return Kind<F, A> */
    public function uncancelable(callable $body): Kind;

    /** @return Kind<F, B> */
    public function forceR(Kind $fa, Kind $fb): Kind;

    /** @return Kind<F, A> */
    public function guaranteeCase(Kind $fa, callable $fin): Kind;

    /** @return Kind<F, B> */
    public function bracket(Kind $acquire, callable $use, callable $release): Kind;
}
