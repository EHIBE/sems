<?php

declare(strict_types=1);

use App\Features\Standings\Models\DeductionReportPhoto;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Database\Factories\DeductionReportPhotoFactory;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Storage::fake('local');
});

function storedEvidencePhoto(): DeductionReportPhoto
{
    $photo = DeductionReportPhotoFactory::new()->createOne(['mime' => 'image/webp']);
    Storage::disk('local')->put($photo->path, 'webp-bytes');

    return $photo;
}

it('streams an evidence photo privately to admin, SSG and COA', function (Role $role): void {
    $photo = storedEvidencePhoto();

    $response = actingAs(Users::with($role))->get(route('staff.evidence-photos.show', ['photo' => $photo->id]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Disposition', 'inline');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($response->streamedContent())->toBe('webp-bytes');
})->with([Role::Admin, Role::Organizer, Role::Tabulator]);

it('refuses the other roles with 403 and an auth.denied row', function (Role $role): void {
    $photo = storedEvidencePhoto();

    actingAs(Users::with($role))->get(route('staff.evidence-photos.show', ['photo' => $photo->id]))->assertForbidden();

    expect(AuditLogReader::all('auth.denied')[0]['reason'] ?? null)->toBe('standings.view_deduction_reports');
})->with([Role::Publication, Role::Volunteer]);

it('answers a guest with 401', function (): void {
    get(route('staff.evidence-photos.show', ['photo' => storedEvidencePhoto()->id]))->assertUnauthorized();
});

it('answers 404 for an unknown photo and for a photo whose file is gone', function (): void {
    $photo = storedEvidencePhoto();
    Storage::disk('local')->delete($photo->path);
    $tabulator = Users::with(Role::Tabulator);

    actingAs($tabulator)->get(route('staff.evidence-photos.show', ['photo' => 999999]))->assertNotFound();
    actingAs($tabulator)->get(route('staff.evidence-photos.show', ['photo' => $photo->id]))->assertNotFound();
});
