<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\HTMLLorem;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerRandomHtml
{
    public function __construct(public readonly int $maxDepth = 4, public readonly int $maxWidth = 4)
    {
    }
}
