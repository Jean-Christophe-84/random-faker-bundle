<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\NumbersAndStrings;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerRandomFloat
{
    public function __construct(
        public readonly ?int $nbMaxDecimals = null,
        public readonly float $min = 0,
        public readonly ?float $max = null
    ) {
    }
}
