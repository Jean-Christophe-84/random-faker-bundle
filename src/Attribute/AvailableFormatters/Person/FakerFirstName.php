<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\AvailableFormatters\Person;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerFirstName
{
    public function __construct(public readonly ?string $gender = null)
    {
    }
}
