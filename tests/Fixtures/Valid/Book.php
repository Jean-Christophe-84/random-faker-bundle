<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Fixtures\Valid;

use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'book')]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 255)]
    public string $title = '';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    public ?string $price = null;

    #[ORM\Column(type: 'datetime')]
    public DateTimeInterface $publishedAt;

    #[ORM\Column(name: 'isbn_code', length: 20, unique: true)]
    public string $isbn = '';

    #[ORM\ManyToOne(targetEntity: Author::class)]
    #[ORM\JoinColumn(nullable: false)]
    public Author $author;
}
