<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerNumber
{
    public function __construct(public readonly int $number)
    {
    }
}
