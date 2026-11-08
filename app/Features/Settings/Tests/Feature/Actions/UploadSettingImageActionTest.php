<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Actions\UploadSettingImageAction;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Features\Settings\Models\Setting;
use App\Shared\Authorization\Role;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\PhotoTooLargeException;
use App\Shared\Media\UnsupportedPhotoException;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * @param  int<1, max>  $width
 * @param  int<1, max>  $height
 */
function brandingPng(int $width = 4, int $height = 4): string
{
    $image = imagecreatetruecolor($width, $height);

    if ($image === false) {
        throw new RuntimeException('GD could not create an image.');
    }

    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

function brandingSuperAdmin(): User
{
    return User::factory()->superAdmin()->create();
}

function brandingStoredLogo(SettingKey $key): string
{
    return app(SettingsReader::class)->string($key);
}

beforeEach(function (): void {
    Storage::fake(Branding::DISK);
});

it('stores a re-encoded logo under a random name on the public disk and audits the path only', function (): void {
    $actor = brandingSuperAdmin()->toActorData();

    $change = app(UploadSettingImageAction::class)->execute($actor, SettingKey::BrandingTabulatorLogo, brandingPng());

    $path = brandingStoredLogo(SettingKey::BrandingTabulatorLogo);
    $audit = DB::table('audit_log')->where('action', 'settings.updated')->latest('id')->first();

    expect($change->changed)->toBeTrue()
        ->and($path)->toMatch('/\Abranding\/[A-Za-z0-9]{40}\.png\z/')
        ->and(Storage::disk(Branding::DISK)->exists($path))->toBeTrue()
        ->and($audit)->not->toBeNull()
        ->and(json_decode(is_string($audit?->after) ? $audit->after : '', true))->toBe(['key' => SettingKey::BrandingTabulatorLogo->value, 'value' => $path])
        ->and(strlen(is_string($audit?->after) ? $audit->after : ''))->toBeLessThan(300);
});

it('removes the old logo after a replacement commits', function (): void {
    $actor = brandingSuperAdmin()->toActorData();
    $upload = app(UploadSettingImageAction::class);

    $upload->execute($actor, SettingKey::BrandingAdminLogo, brandingPng());

    $first = brandingStoredLogo(SettingKey::BrandingAdminLogo);
    app(SettingsReader::class)->flush();

    $upload->execute($actor, SettingKey::BrandingAdminLogo, brandingPng(6, 6));
    app(SettingsReader::class)->flush();
    $second = brandingStoredLogo(SettingKey::BrandingAdminLogo);

    expect($second)->not->toBe($first)
        ->and(Storage::disk(Branding::DISK)->exists($first))->toBeFalse()
        ->and(Storage::disk(Branding::DISK)->exists($second))->toBeTrue();
});

it('refuses an SVG, a file that only claims to be a PNG and an oversized file, and keeps the old logo', function (string $bytes, string $exception): void {
    $actor = brandingSuperAdmin()->toActorData();
    $upload = app(UploadSettingImageAction::class);
    $upload->execute($actor, SettingKey::BrandingPublicLogo, brandingPng());

    $kept = brandingStoredLogo(SettingKey::BrandingPublicLogo);
    app(SettingsReader::class)->flush();

    expect(fn () => $upload->execute($actor, SettingKey::BrandingPublicLogo, $bytes))->toThrow($exception);

    app(SettingsReader::class)->flush();

    expect(brandingStoredLogo(SettingKey::BrandingPublicLogo))->toBe($kept)
        ->and(Storage::disk(Branding::DISK)->files('branding'))->toBe([$kept]);
})->with([
    'an svg with script' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', UnsupportedPhotoException::class],
    'html renamed to png' => ["\x89PNG\r\n\x1a\n<script>alert(1)</script>", UnsupportedPhotoException::class],
    'a file over the size limit' => [str_repeat('x', PhotoStore::MAX_BYTES + 1), PhotoTooLargeException::class],
]);

it('lets only a super administrator upload a logo and audits the refusal', function (Role $role): void {
    $actor = User::factory()->state(['role' => $role, 'email' => $role->value.'@example.test'])->createOne()->toActorData();
    $denials = DB::table('audit_log')->where('action', 'auth.denied')->count();

    expect(fn () => app(UploadSettingImageAction::class)->execute($actor, SettingKey::BrandingOrganisationLogo, brandingPng()))
        ->toThrow(ForbiddenException::class);

    expect(Storage::disk(Branding::DISK)->allFiles())->toBe([])
        ->and(DB::table('audit_log')->where('action', 'auth.denied')->count())->toBe($denials + 1)
        ->and(Setting::query()->where('key', SettingKey::BrandingOrganisationLogo->value)->exists())->toBeFalse();
})->with([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('refuses an upload for a setting that is not an image', function (): void {
    expect(fn () => app(UploadSettingImageAction::class)->execute(brandingSuperAdmin()->toActorData(), SettingKey::BrandingAdminLabel, brandingPng()))
        ->toThrow(InvalidSettingValueException::class);

    expect(Storage::disk(Branding::DISK)->allFiles())->toBe([]);
});
