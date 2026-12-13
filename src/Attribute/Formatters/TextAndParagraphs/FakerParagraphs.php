<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\TextAndParagraphs;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerParagraphs
{
    public function __construct(public readonly int $nb = 3, public readonly bool $asText = false)
    {
    }
}
