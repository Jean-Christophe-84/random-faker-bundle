<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Miscellaneous;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerBoolean
{
    public function __construct(public readonly int $chanceOfGettingTrue = 50)
    {
    }
}
