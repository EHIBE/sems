<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Settings\Actions\UploadSettingImageAction;
use App\Features\Settings\Models\Setting;
use App\Shared\Media\PhotoStore;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Database\Seeder;
use RuntimeException;

final class BrandingSeeder extends Seeder
{
    private const array LOGOS = [
        'branding.organisation.logo' => 'nddu.png',
        'branding.public.logo' => 'nddu.png',
        'branding.panel.admin.logo' => 'jpg.png',
        'branding.panel.organizer.logo' => 'ssg.png',
        'branding.panel.tabulator.logo' => 'coa.png',
        'branding.panel.publication.logo' => 'tvp.png',
    ];

    public function __construct(private readonly Filesystems $filesystems) {}

    public function run(): void
    {
        $this->call(BrandingTextSeeder::class);

        $store = new PhotoStore($this->filesystems, Branding::DISK, PhotoStore::LOGO_TYPES);

        foreach (self::LOGOS as $key => $file) {
            if (Setting::query()->whereNull('edition_id')->where('key', $key)->exists()) {
                continue;
            }

            $stored = $store->store($this->brandImage($file), UploadSettingImageAction::DIRECTORY);

            Setting::query()->create(['edition_id' => null, 'key' => SettingKey::from($key)->value, 'value' => $stored->path]);
        }
    }

    private function brandImage(string $file): string
    {
        $bytes = file_get_contents(public_path('images/brand/'.$file));

        if ($bytes === false) {
            throw new RuntimeException('The brand image '.$file.' could not be read.');
        }

        return $bytes;
    }
}
