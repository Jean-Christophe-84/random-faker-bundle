<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\DateAndTime;

use Attribute;
use DateTime;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
readonly class FakerDateTimeThisCentury
{
    public function __construct(
        public DateTime|int|string $max = 'now',
        public ?string $timezone = null
    ) {
    }
}
