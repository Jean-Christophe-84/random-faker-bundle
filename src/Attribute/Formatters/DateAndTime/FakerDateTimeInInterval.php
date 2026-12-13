<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\DateAndTime;

use Attribute;
use DateTime;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerDateTimeInInterval
{
    public function __construct(
        public readonly DateTime|string $date = '-30 years',
        public readonly string $interval = '+5 days',
        public readonly ?string $timezone = null
    ) {
    }
}
