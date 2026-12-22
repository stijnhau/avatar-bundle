<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Tests\App;

use Doctrine\ORM\Mapping as ORM;
use Stijnhau\AvatarBundle\Model\AvatarTrait;
use Stijnhau\AvatarBundle\Model\AvatarUserInterface;

#[ORM\Entity]
class User implements AvatarUserInterface
{
    use AvatarTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(unique: true)]
    public string $name = '';

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
