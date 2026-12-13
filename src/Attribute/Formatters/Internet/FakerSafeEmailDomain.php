<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Internet;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
readonly class FakerSafeEmailDomain
{
}
