# Avatar bundle

Profile pictures for Symfony apps with Doctrine: checks and stores an upload, replaces and removes the old file, and shows the user's initial when there is no picture. The pages and routes stay in your app.

- JPEG, PNG, WebP and GIF, recognised by their contents. The uploaded name and type are never trusted.
- A file is only deleted once the database no longer points at it, and a failed save leaves no file behind.
- Messages in English, Dutch and French.

Pictures are stored as they were uploaded: not resized, and with whatever a camera wrote into the file (which can include a location).

## Install

```sh
composer require stijnhau/avatar-bundle
```

Needs PHP 8.4 and Symfony 8.1 or later. Without Flex, add `Stijnhau\AvatarBundle\StijnhauAvatarBundle` to `config/bundles.php`.

Put the picture on your user, then make a migration for the new column, `avatar_filename`:

```php
use Stijnhau\AvatarBundle\Model\AvatarTrait;
use Stijnhau\AvatarBundle\Model\AvatarUserInterface;

class User implements AvatarUserInterface
{
    use AvatarTrait;
```

An entity that already has such a column can implement the interface itself.

Pictures go in `public/uploads/avatars`. Keep that directory out of git, and on a volume if you deploy with Docker, or every deploy loses them.

## Use

```php
#[Route('/account/avatar', methods: ['POST'])]
#[IsCsrfTokenValid('avatar')]
public function upload(#[CurrentUser] User $user, Avatars $avatars, #[MapUploadedFile] ?UploadedFile $avatar = null): Response
{
    try {
        $avatars->upload($user, $avatar);
    } catch (AvatarException $e) {
        $this->addFlash('error', $e->toMessage());
    }

    return $this->redirectToRoute('account');
}
```

```twig
{{ avatar(user, user.username, 80) }}

<form method="post" action="{{ path('account_avatar') }}" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="{{ csrf_token('avatar') }}">
    {{ avatar_input({id: 'avatar'}) }}
    <button>Upload</button>
</form>
```

| | |
|---|---|
| `Avatars::upload($user, $file)` | Stores the picture and saves the user. Throws an `AvatarException`, whose `trans()` gives the message in the user's language. |
| `Avatars::remove($user)` | Back to no picture. |
| `Avatars::deleteFile($filename)` | Only the file, for when you clear the user in a transaction of your own, such as deleting an account. Call it after the commit. |
| `Avatars::url($user)` / `avatar_url(user)` | The picture's address, or null. |
| `avatar(user, name, size = 32)` | The picture, or the first letter of the name on a colour of the user's own. |
| `avatar_input(attributes = {})` | The file field, called `avatar`. Warns before uploading a file that is too large. |

## Configuration

The defaults:

```yaml
# config/packages/stijnhau_avatar.yaml
stijnhau_avatar:
    directory: '%kernel.project_dir%/public/uploads/avatars'
    public_path: uploads/avatars # the same place, as the browser sees it
    max_size: 2M
```

PHP has a limit too, 2 MB unless you change `upload_max_filesize`. The lower one counts.

## Tests

```sh
composer install
vendor/bin/phpunit
```
