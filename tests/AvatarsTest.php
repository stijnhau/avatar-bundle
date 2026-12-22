<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Tests;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Stijnhau\AvatarBundle\Avatars;
use Stijnhau\AvatarBundle\Exception\AvatarError;
use Stijnhau\AvatarBundle\Exception\AvatarException;
use Stijnhau\AvatarBundle\Tests\App\TestKernel;
use Stijnhau\AvatarBundle\Tests\App\User;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AvatarsTest extends KernelTestCase
{
    /** 1x1 each. */
    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    private const string GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
    private const string WEBP = 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==';

    private Avatars $avatars;
    private EntityManagerInterface $em;
    private string $uploads;

    protected function setUp(): void
    {
        $this->uploads = TestKernel::dir().TestKernel::UPLOADS;
        $this->clear();
        self::bootKernel();
        $this->avatars = self::getContainer()->get('test.avatars');
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    protected function tearDown(): void
    {
        $this->clear();
        parent::tearDown();
    }

    #[DataProvider('images')]
    public function testAnImageIsStoredUnderANameOfItsOwn(string $contents, string $clientName, string $extension): void
    {
        $user = $this->user();

        $this->avatars->upload($user, $this->file($contents, $clientName));

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}\.'.$extension.'$/', (string) $user->getAvatarFilename());
        self::assertSame([$user->getAvatarFilename()], $this->stored());
        self::assertSame('/uploads/avatars/'.$user->getAvatarFilename().'?v1', $this->avatars->url($user));

        $this->em->clear();
        self::assertSame($user->getAvatarFilename(), $this->em->find(User::class, $user->getId())?->getAvatarFilename(), 'Saved.');
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function images(): iterable
    {
        yield 'png' => [base64_decode(self::PNG), 'me.png', 'png'];
        yield 'gif' => [base64_decode(self::GIF), 'me.gif', 'gif'];
        yield 'webp' => [base64_decode(self::WEBP), 'me.webp', 'webp'];
        yield 'a png that says it is a script' => [base64_decode(self::PNG), '../shell.php', 'png'];
    }

    public function testANewPictureReplacesTheOldOne(): void
    {
        $user = $this->user();
        $this->avatars->upload($user, $this->file());
        $first = $user->getAvatarFilename();

        $this->avatars->upload($user, $this->file());

        self::assertNotSame($first, $user->getAvatarFilename());
        self::assertSame([$user->getAvatarFilename()], $this->stored());
    }

    public function testRemoving(): void
    {
        $user = $this->user();
        $this->avatars->upload($user, $this->file());

        $this->avatars->remove($user);
        $this->avatars->remove($user);

        self::assertNull($user->getAvatarFilename());
        self::assertNull($this->avatars->url($user));
        self::assertSame([], $this->stored());
    }

    #[DataProvider('refusals')]
    public function testWhatIsRefused(?\Closure $file, AvatarError $reason): void
    {
        $user = $this->user();
        $this->avatars->upload($user, $this->file());
        $before = $user->getAvatarFilename();

        try {
            $this->avatars->upload($user, null === $file ? null : $file());
            self::fail('Refused.');
        } catch (AvatarException $e) {
            self::assertSame($reason, $e->reason);
        }

        self::assertSame($before, $user->getAvatarFilename());
        self::assertSame([$before], $this->stored());
    }

    /** @return iterable<string, array{?\Closure, AvatarError}> */
    public static function refusals(): iterable
    {
        yield 'nothing' => [null, AvatarError::NoFile];
        yield 'an empty field' => [static fn () => self::failed(\UPLOAD_ERR_NO_FILE), AvatarError::NoFile];
        yield 'text' => [static fn () => self::file('hello', 'me.png'), AvatarError::NotAnImage];
        yield 'a page' => [static fn () => self::file('<html><script>alert(1)</script></html>', 'me.png'), AvatarError::NotAnImage];
        yield 'an svg' => [static fn () => self::file('<svg xmlns="http://www.w3.org/2000/svg"/>', 'me.svg'), AvatarError::NotAnImage];
        yield 'only the start of a png' => [static fn () => self::file("\x89PNG\r\n\x1a\n", 'me.png'), AvatarError::NotAnImage];
        yield 'over max_size' => [static fn () => self::file(base64_decode(self::PNG).str_repeat('x', 100 * 1024), 'me.png'), AvatarError::TooLarge];
        yield 'over what PHP takes' => [static fn () => self::failed(\UPLOAD_ERR_INI_SIZE), AvatarError::TooLarge];
        yield 'cut off' => [static fn () => self::failed(\UPLOAD_ERR_PARTIAL), AvatarError::NotStored];
    }

    public function testAFailedSaveKeepsTheOldPictureAndNotTheNewOne(): void
    {
        $user = $this->user('taken');
        $other = $this->user('other');
        $this->avatars->upload($other, $this->file());
        $before = $other->getAvatarFilename();
        $other->name = 'taken';

        try {
            $this->avatars->upload($other, $this->file());
            self::fail('The name is taken.');
        } catch (UniqueConstraintViolationException) {
        }

        self::assertSame($before, $other->getAvatarFilename());
        self::assertSame([$before], $this->stored());
        self::assertNull($user->getAvatarFilename());
    }

    public function testDeletingAFileStaysInTheDirectory(): void
    {
        $outside = TestKernel::dir().'/keep.txt';
        file_put_contents($outside, 'keep');

        $this->avatars->deleteFile('../keep.txt');
        $this->avatars->deleteFile('gone.png');
        $this->avatars->deleteFile(null);
        $this->avatars->deleteFile('');

        self::assertFileExists($outside);
        unlink($outside);
    }

    public function testTheMessagesAreTranslated(): void
    {
        $translator = self::getContainer()->get('translator');
        $e = new AvatarException(AvatarError::TooLarge, ['%limit%' => '2']);

        self::assertSame('That image is too large: it can be up to 2 MB.', $e->getMessage());
        self::assertSame('Die afbeelding is te groot: maximaal 2 MB.', $e->trans($translator, 'nl'));
        self::assertSame('Cette image est trop lourde : 2 Mo au maximum.', unserialize(serialize($e->toMessage()))->trans($translator, 'fr'));
        foreach (AvatarError::cases() as $error) {
            foreach (['nl', 'fr'] as $locale) {
                self::assertNotSame($error->value, (new AvatarException($error))->trans($translator, $locale));
            }
            self::assertTrue($translator->getCatalogue('en')->has($error->value, 'StijnhauAvatarBundle'));
        }
    }

    public function testTheTwigFunctions(): void
    {
        $user = $this->user();
        $twig = self::getContainer()->get('twig');
        $template = $twig->createTemplate('{{ avatar(user, "<élodie", 48) }}|{{ avatar(user, "élodie") }}|{{ avatar_url(user) ?? "none" }}');

        [$escaped, $initial, $url] = explode('|', $template->render(['user' => $user]));
        self::assertStringContainsString('>&lt;</span>', $escaped);
        self::assertStringContainsString('width:48px;height:48px', $escaped);
        self::assertStringContainsString('>É</span>', $initial);
        self::assertSame('none', $url);

        $this->avatars->upload($user, $this->file());
        [$picture, , $url] = explode('|', $template->render(['user' => $user]));
        self::assertStringStartsWith('<img class="avatar" src="'.$url.'" alt=""', $picture);

        $input = $twig->createTemplate('{{ avatar_input({id: "me", disabled: true, multiple: false}) }}')->render();
        self::assertStringContainsString('accept="image/jpeg,image/png,image/webp,image/gif"', $input);
        self::assertStringContainsString('data-max-size="102400"', $input);
        self::assertStringContainsString('up to 0.1 MB', $input);
        self::assertStringEndsWith(' id="me" disabled>', trim($input));
    }

    private function user(string $name = 'player'): User
    {
        $this->em->persist($user = new User($name));
        $this->em->flush();

        return $user;
    }

    private static function file(?string $contents = null, string $name = 'me.png'): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'avatar');
        file_put_contents($path, $contents ?? base64_decode(self::PNG));

        return new UploadedFile($path, $name, 'image/png', test: true);
    }

    private static function failed(int $error): UploadedFile
    {
        return new UploadedFile('', 'me.png', null, $error, test: true);
    }

    /** @return list<string> */
    private function stored(): array
    {
        return array_map(basename(...), glob($this->uploads.'/*') ?: []);
    }

    private function clear(): void
    {
        array_map(unlink(...), glob($this->uploads.'/*') ?: []);
    }
}
