<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\DateAndTime;

use Attribute;
use DateTime;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
readonly class FakerTime
{
    public function __construct(
        public string $format = 'H:i:s',
        public DateTime|int|string $max = 'now'
    ) {
    }
}
