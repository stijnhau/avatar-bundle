<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Exception;

use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * An upload that was refused. The message is English and fit to show;
 * trans() gives it in the user's language (en, nl, fr), and an app with its
 * own wording switches on $reason.
 */
final class AvatarException extends \RuntimeException implements TranslatableInterface
{
    /**
     * @param array<string, string> $parameters of the message
     */
    public function __construct(
        public readonly AvatarError $reason,
        public readonly array $parameters = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct(strtr($reason->value, $parameters), previous: $previous);
    }

    /** The message on its own, e.g. for a flash: that goes in the session, where an exception can't. */
    public function toMessage(): TranslatableMessage
    {
        return new TranslatableMessage($this->reason->value, $this->parameters, 'StijnhauAvatarBundle');
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->toMessage()->trans($translator, $locale);
    }
}
