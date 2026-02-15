<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * @template F
 * @extends Applicative<F>
 * @extends MonoidK<F>
 */
interface Alternative extends Applicative, MonoidK
{
}
