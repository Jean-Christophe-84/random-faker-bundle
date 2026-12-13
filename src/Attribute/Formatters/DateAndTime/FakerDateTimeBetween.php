<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\DateAndTime;

use Attribute;
use DateTime;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerDateTimeBetween
{
    public function __construct(public readonly DateTime|string $startDate = '-30 years', public readonly DateTime|string $endDate = 'now', public readonly ?string $timezone = null)
    {
    }
}
