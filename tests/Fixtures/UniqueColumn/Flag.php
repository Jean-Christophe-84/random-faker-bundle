<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Fixtures\UniqueColumn;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'flag')]
class Flag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column(unique: true)]
    public bool $enabled = false;
}
