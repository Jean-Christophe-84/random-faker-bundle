<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Locales\fr_FR\Person;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerNir
{
    public function __construct(public readonly ?string $gender = null, public readonly bool $formatted = false)
    {
    }
}
