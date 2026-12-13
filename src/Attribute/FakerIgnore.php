<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerIgnore
{
    public function __construct(public readonly ?bool $ignore = null)
    {
    }
}
