<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Internet;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerPassword
{
    public function __construct(public readonly int $minLength = 6, public readonly int $maxLength = 20)
    {
    }
}
