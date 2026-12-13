<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\AvailableFormatters\Person;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
readonly class FakerFirstName
{
    public function __construct(public ?string $gender = null)
    {
    }
}
