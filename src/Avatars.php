<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle;

use Doctrine\ORM\EntityManagerInterface;
use Stijnhau\AvatarBundle\Exception\AvatarError;
use Stijnhau\AvatarBundle\Exception\AvatarException;
use Stijnhau\AvatarBundle\Model\AvatarUserInterface;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Stores, replaces and removes users' pictures. A file is only deleted once
 * the database no longer points at it.
 */
final readonly class Avatars
{
    /** What an upload may be, and the only extensions a stored file gets. */
    public const array EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * @param string $publicPath $directory as the browser sees it
     * @param int    $maxSize    in bytes
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private string $directory,
        private string $publicPath,
        private int $maxSize,
        private ?Packages $packages = null,
    ) {
    }

    /**
     * Makes $file the user's picture and deletes the one they had. Flushes.
     *
     * @throws AvatarException when there is no file, or not one that can be used
     */
    public function upload(AvatarUserInterface $user, ?UploadedFile $file): void
    {
        $extension = $this->check($file);
        // Never the uploaded name: it can say who someone is, and where the file ends up.
        $filename = bin2hex(random_bytes(16)).'.'.$extension;

        try {
            $file->move($this->directory, $filename);
        } catch (FileException $e) {
            throw new AvatarException(AvatarError::NotStored, previous: $e);
        }

        $previous = $user->getAvatarFilename();
        $user->setAvatarFilename($filename);
        try {
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            $user->setAvatarFilename($previous);
            $this->deleteFile($filename);

            throw $e;
        }

        $this->deleteFile($previous);
    }

    /** Back to no picture. Flushes. */
    public function remove(AvatarUserInterface $user): void
    {
        $previous = $user->getAvatarFilename();
        $user->setAvatarFilename(null);
        $this->entityManager->flush();

        $this->deleteFile($previous);
    }

    /**
     * Deletes a stored file and leaves the user alone: for an app that clears
     * the user inside a transaction of its own, to call after the commit.
     */
    public function deleteFile(?string $filename): void
    {
        if (null === $filename || '' === $filename) {
            return;
        }

        $path = $this->directory.'/'.basename($filename);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** The picture's address, or null when the user has none. */
    public function url(AvatarUserInterface $user): ?string
    {
        $filename = $user->getAvatarFilename();
        if (null === $filename || '' === $filename) {
            return null;
        }

        $path = trim($this->publicPath, '/').'/'.$filename;

        return $this->packages?->getUrl($path) ?? '/'.$path;
    }

    /** The largest upload that gets through, in bytes: max_size, or PHP's own limit when that is lower. */
    public function maxSize(): int
    {
        return (int) min($this->maxSize, UploadedFile::getMaxFilesize());
    }

    /**
     * @phpstan-assert UploadedFile $file
     *
     * @return string the extension to store it under
     */
    private function check(?UploadedFile $file): string
    {
        if (null === $file || \UPLOAD_ERR_NO_FILE === $file->getError()) {
            throw new AvatarException(AvatarError::NoFile);
        }
        if (\in_array($file->getError(), [\UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE], true)) {
            throw $this->tooLarge();
        }
        if (!$file->isValid()) {
            throw new AvatarException(AvatarError::NotStored);
        }
        if ($file->getSize() > $this->maxSize) {
            throw $this->tooLarge();
        }

        // Both from the contents, never from what the browser says it is: the
        // first is fooled by a file that only starts like an image.
        $extension = self::EXTENSIONS[$file->getMimeType()] ?? null;
        $image = @getimagesize($file->getPathname());
        if (null === $extension || false === $image || $extension !== (self::EXTENSIONS[$image['mime']] ?? null)) {
            throw new AvatarException(AvatarError::NotAnImage);
        }

        return $extension;
    }

    private function tooLarge(): AvatarException
    {
        return new AvatarException(AvatarError::TooLarge, ['%limit%' => self::megabytes($this->maxSize())]);
    }

    /** 2 MB as "2", 1.5 MB as "1.5". */
    public static function megabytes(int $bytes): string
    {
        return (string) max(0.1, floor($bytes / 1024 / 1024 * 10) / 10);
    }
}
