<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Internet;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerSlug
{
    public function __construct(public readonly int $nbWords = 6, public readonly bool $variableNbWords = true)
    {
    }
}
