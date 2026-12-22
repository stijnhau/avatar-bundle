<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Exception;

enum AvatarError: string
{
    case NoFile = 'Choose an image to upload.';
    case NotAnImage = 'That isn\'t an image we can use. Upload a JPEG, PNG, WebP or GIF.';
    case TooLarge = 'That image is too large: it can be up to %limit% MB.';
    case NotStored = 'The image couldn\'t be saved. Please try again.';
}
