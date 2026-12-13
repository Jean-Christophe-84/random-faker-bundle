<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Version;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerSemver
{
    public function __construct(public readonly bool $preRelease = false, public readonly bool $build = false)
    {
    }
}
