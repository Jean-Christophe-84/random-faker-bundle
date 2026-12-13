<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Payment;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerCreditCardNumber
{
    public function __construct(
        public readonly ?string $type = null,
        public readonly bool $formatted = false,
        public readonly string $separator = '-'
    ) {
    }
}
