<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\NumbersAndStrings;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerRandomElement
{
    /**
     * @param array<array-key, mixed> $array
     */
    public function __construct(public readonly array $array = ['a', 'b', 'c'])
    {
    }
}
