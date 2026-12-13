<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\File;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerFile
{
    public function __construct(public readonly string $sourceDirectory = '/tmp', public readonly string $targetDirectory = '/tmp', public readonly bool $fullPath = true)
    {
    }
}
