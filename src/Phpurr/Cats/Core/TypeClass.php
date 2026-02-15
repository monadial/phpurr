<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

use Attribute;

/**
 * Marker attribute for interfaces that serve as typeclass definitions.
 *
 * Placing this on an interface declares it as a typeclass, enabling
 * tooling, IDE support, and the instance resolution system to
 * recognise it.
 *
 * Usage:
 *   #[TypeClass]
 *   interface Eq { ... }
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TypeClass
{
}
