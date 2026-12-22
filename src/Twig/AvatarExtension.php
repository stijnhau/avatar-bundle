<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Twig;

use Stijnhau\AvatarBundle\Avatars;
use Stijnhau\AvatarBundle\Model\AvatarUserInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * avatar(user, name, size = 32): the picture, or the name's initial.
 * avatar_url(user): its address, or null.
 * avatar_input(attributes = {}): the file field ("avatar"), which says so right away when a file is too large.
 */
final class AvatarExtension extends AbstractExtension
{
    public function __construct(
        private readonly Avatars $avatars,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('avatar', $this->avatar(...), ['needs_environment' => true, 'is_safe' => ['html']]),
            new TwigFunction('avatar_url', $this->avatars->url(...)),
            new TwigFunction('avatar_input', $this->input(...), ['needs_environment' => true, 'is_safe' => ['html']]),
        ];
    }

    private function avatar(Environment $twig, AvatarUserInterface $user, string $name, int $size = 32): string
    {
        return $twig->render('@StijnhauAvatar/avatar.html.twig', [
            'url' => $this->avatars->url($user),
            'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
            // A colour of each user's own, fixed by their id.
            'hue' => crc32((string) $user->getId()) % 360,
            'size' => $size,
        ]);
    }

    /**
     * @param array<string, string|int|bool> $attributes
     */
    private function input(Environment $twig, array $attributes = []): string
    {
        return $twig->render('@StijnhauAvatar/input.html.twig', [
            'attributes' => $attributes,
            'accept' => implode(',', array_keys(Avatars::EXTENSIONS)),
            'max_size' => $this->avatars->maxSize(),
            'limit' => Avatars::megabytes($this->avatars->maxSize()),
        ]);
    }
}
