<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\TextAndParagraphs;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerText
{
    public function __construct(public readonly int $maxNbChars = 200)
    {
    }
}
