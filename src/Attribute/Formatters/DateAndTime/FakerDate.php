<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\DateAndTime;

use Attribute;
use DateTime;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerDate
{
    public function __construct(
        public readonly string $format = 'Y-m-d',
        public readonly DateTime|int|string $max = 'now'
    ) {
    }
}
