<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Locales\fr_FR\Payment;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerVat
{
    public function __construct(public readonly bool $spacedNationalPrefix = true)
    {
    }
}
