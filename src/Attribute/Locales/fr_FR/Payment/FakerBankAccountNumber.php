<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Locales\fr_FR\Payment;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerBankAccountNumber
{
    public function __construct(public readonly string $prefix = '', public readonly string $countryCode = 'FR', public readonly ?int $length = null)
    {
    }
}
