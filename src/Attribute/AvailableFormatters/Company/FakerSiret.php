<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\AvailableFormatters\Company;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
readonly class FakerSiret
{
    public function __construct(public bool $formatted = true)
    {
    }
}
