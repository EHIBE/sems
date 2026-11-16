<?php

declare(strict_types=1);

namespace Tests;

use App\Shared\Settings\Branding;
use Database\Seeders\BrandingTextSeeder;
use Illuminate\Foundation\Testing\Attributes\Seeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

#[Seeder(BrandingTextSeeder::class)]
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Branding::DISK);
    }
}
