<?php

declare(strict_types=1);

namespace RandomFakerBundle\Attribute\Formatters\Image;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
class FakerImage
{
    public function __construct(
        public readonly ?string $dir = null,
        public readonly int $width = 640,
        public readonly int $height = 480,
        public readonly ?string $category = null,
        public readonly bool $fullPath = true,
        public readonly bool $randomize = true,
        public readonly ?string $word = null,
        public readonly bool $gray = false,
        public readonly string $format = 'png'
    ) {
    }
}
