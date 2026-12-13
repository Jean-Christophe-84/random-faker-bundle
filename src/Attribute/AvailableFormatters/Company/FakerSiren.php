<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\AvailableFormatters\Company;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerSiren
{
    public function __construct(public readonly bool $formatted = true)
    {
    }
}
