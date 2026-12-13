<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Payment;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerIban
{
    public function __construct(
        public readonly ?string $countryCode = null,
        public readonly string $prefix = '',
        public readonly ?int $length = null
    ) {
    }
}
