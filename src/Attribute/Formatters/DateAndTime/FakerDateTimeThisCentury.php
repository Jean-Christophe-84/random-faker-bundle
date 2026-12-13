<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\DateAndTime;

use Attribute;
use DateTime;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerDateTimeThisCentury
{
    public function __construct(
        public readonly DateTime|int|string $max = 'now',
        public readonly ?string $timezone = null
    ) {
    }
}
