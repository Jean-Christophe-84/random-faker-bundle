<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\DateAndTime;

use Attribute;
use DateTime;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerMonthName
{
    public function __construct(public readonly DateTime|int|string $max = 'now')
    {
    }
}
