<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\TextAndParagraphs;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerParagraph
{
    public function __construct(
        public readonly int $nbSentences = 3,
        public readonly bool $variableNbSentences = true
    ) {
    }
}
