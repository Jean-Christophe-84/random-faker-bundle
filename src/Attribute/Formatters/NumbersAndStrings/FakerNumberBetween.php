<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\NumbersAndStrings;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerNumberBetween
{
    public function __construct(public readonly int $int1, public readonly int $int2)
    {
    }
}
