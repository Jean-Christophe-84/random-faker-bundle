<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Payment;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerCreditCardExpirationDateString
{
    public function __construct(
        public readonly bool $valid = true,
        public readonly ?string $expirationDateFormat = null
    ) {
    }
}
