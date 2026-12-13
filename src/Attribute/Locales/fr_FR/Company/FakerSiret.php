<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Locales\fr_FR\Company;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerSiret
{
    public function __construct(public readonly bool $formatted = true)
    {
    }
}
