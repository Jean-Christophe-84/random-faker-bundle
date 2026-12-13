<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\AvailableFormatters\Address;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerLongitude
{
    public function __construct(public readonly float $min = -180, public readonly float $max = 180)
    {
    }
}
