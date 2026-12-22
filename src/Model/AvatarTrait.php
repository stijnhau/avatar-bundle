<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The picture on the app's user entity (AvatarUserInterface): the column
 * avatar_filename.
 */
trait AvatarTrait
{
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $avatarFilename = null;

    public function getAvatarFilename(): ?string
    {
        return $this->avatarFilename;
    }

    public function setAvatarFilename(?string $avatarFilename): void
    {
        $this->avatarFilename = $avatarFilename;
    }
}
