<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Color;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
readonly class FakerRgbColorAsArray
{
}
