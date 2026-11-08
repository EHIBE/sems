<?php

declare(strict_types=1);

namespace Tests;

use Database\Seeders\BrandingTextSeeder;
use Illuminate\Foundation\Testing\Attributes\Seeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

#[Seeder(BrandingTextSeeder::class)]
abstract class TestCase extends BaseTestCase {}
