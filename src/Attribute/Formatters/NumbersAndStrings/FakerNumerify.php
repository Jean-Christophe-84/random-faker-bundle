<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\NumbersAndStrings;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerNumerify
{
    public function __construct(public readonly string $string = '###')
    {
    }
}
