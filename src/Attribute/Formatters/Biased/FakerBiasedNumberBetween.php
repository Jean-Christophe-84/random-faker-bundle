<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Biased;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerBiasedNumberBetween
{
    public function __construct(public readonly int $min = 0, public readonly int $max = 100, public readonly string $function = 'sqrt')
    {
    }
}
