<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Model;

/** The app's user. AvatarTrait implements everything but getId(). */
interface AvatarUserInterface
{
    /**
     * Picks the colour behind the initial of someone without a picture.
     *
     * @return int|string|\Stringable|null
     */
    public function getId();

    /** The stored file's name, without a path; null without a picture. */
    public function getAvatarFilename(): ?string;

    /**
     * For Avatars: use its upload() and remove(), which take care of the files.
     *
     * @return void|static
     */
    public function setAvatarFilename(?string $avatarFilename);
}
