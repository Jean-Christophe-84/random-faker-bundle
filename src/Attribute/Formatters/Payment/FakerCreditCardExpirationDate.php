<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Payment;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerCreditCardExpirationDate
{
    public function __construct(public readonly bool $valid = true)
    {
    }
}
