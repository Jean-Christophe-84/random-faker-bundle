<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\AvailableFormatters\PhoneNumber;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
readonly class FakerPhoneNumberWithExtension
{
}
