<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Fixtures\Valid;

use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'author')]
class Author
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    public string $name = '';

    #[ORM\Column]
    public bool $active = true;

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $bio = null;

    #[ORM\Column(type: 'date')]
    public DateTimeInterface $birthDate;

    #[ORM\Column(type: 'decimal', precision: 4, scale: 2)]
    public string $rating = '0';

    #[ORM\Column(length: 3)]
    public string $code = '';
}
