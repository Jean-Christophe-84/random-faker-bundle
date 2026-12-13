<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\AvailableFormatters\Text;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerRealText
{
    public function __construct(public readonly float $maxNbChars = 200, public readonly float $indexSize = 2)
    {
    }
}
