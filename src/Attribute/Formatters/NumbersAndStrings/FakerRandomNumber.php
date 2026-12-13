<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\NumbersAndStrings;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerRandomNumber
{
    public function __construct(public readonly ?int $nbDigits = null, public readonly bool $strict = false)
    {
    }
}
