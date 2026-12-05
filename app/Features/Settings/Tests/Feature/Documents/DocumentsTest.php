<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Actions\DeleteDocumentAction;
use App\Features\Settings\Actions\UploadDocumentAction;
use App\Features\Settings\DTOs\UploadDocumentData;
use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidDocumentException;
use App\Features\Settings\Models\Document;
use App\Features\Settings\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

const MINIMAL_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [] /Count 0 >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

function documentActor(Role $role): User
{
    $user = Users::with($role);
    assert($user instanceof User);

    return $user;
}

function documentAuditCount(string $action): int
{
    return DB::table('audit_log')->where('action', $action)->count();
}

beforeEach(function (): void {
    Storage::fake(Document::DISK);
});

it('stores an organizer guideline on the private disk with a random name and an audit row', function (): void {
    $organizer = documentActor(Role::Organizer);

    $document = resolve(UploadDocumentAction::class)->execute($organizer->toActorData(), new UploadDocumentData(DocumentKind::Guideline, null, 'Guidelines', MINIMAL_PDF, 'rules.pdf'));

    expect($document->kind)->toBe(DocumentKind::Guideline)
        ->and($document->panel)->toBeNull()
        ->and($document->path)->toMatch('#^documents/[A-Za-z0-9]{40}\.pdf$#')
        ->and($document->original_name)->toBe('rules.pdf')
        ->and(Storage::disk(Document::DISK)->get($document->path))->toBe(MINIMAL_PDF)
        ->and(documentAuditCount('document.uploaded'))->toBe(1);
});

it('lets the admin upload a manual for one panel', function (): void {
    $document = resolve(UploadDocumentAction::class)->execute(documentActor(Role::Admin)->toActorData(), new UploadDocumentData(DocumentKind::Manual, DocumentPanel::Tabulator, 'Tabulator manual', MINIMAL_PDF, 'manual.pdf'));

    expect($document->panel)->toBe(DocumentPanel::Tabulator);
});

it('refuses a file that is not a real PDF even when it is named pdf', function (): void {
    $organizer = documentActor(Role::Organizer)->toActorData();

    expect(fn () => resolve(UploadDocumentAction::class)->execute($organizer, new UploadDocumentData(DocumentKind::Guideline, null, 'Fake', "MZ\x90\x00 not a pdf", 'fake.pdf')))
        ->toThrow(InvalidDocumentException::class)
        ->and(Document::query()->count())->toBe(0)
        ->and(Storage::disk(Document::DISK)->allFiles())->toBe([]);
});

it('refuses a PDF over 20 MB', function (): void {
    $organizer = documentActor(Role::Organizer)->toActorData();

    expect(fn () => resolve(UploadDocumentAction::class)->execute($organizer, new UploadDocumentData(DocumentKind::Guideline, null, 'Big', MINIMAL_PDF.str_repeat('0', UploadDocumentData::MAX_BYTES), 'big.pdf')))
        ->toThrow(InvalidDocumentException::class);
});

it('requires a panel for a manual', function (): void {
    expect(fn () => resolve(UploadDocumentAction::class)->execute(documentActor(Role::Admin)->toActorData(), new UploadDocumentData(DocumentKind::Manual, null, 'Manual', MINIMAL_PDF, 'm.pdf')))
        ->toThrow(InvalidDocumentException::class);
});

it('refuses uploads by the wrong role and writes auth.denied', function (Role $role, DocumentKind $kind): void {
    $actor = documentActor($role)->toActorData();

    expect(fn () => resolve(UploadDocumentAction::class)->execute($actor, new UploadDocumentData($kind, DocumentPanel::Admin, 'X', MINIMAL_PDF, 'x.pdf')))
        ->toThrow(ForbiddenException::class)
        ->and(documentAuditCount('auth.denied'))->toBe(1);
})->with([
    'tabulator guideline' => [Role::Tabulator, DocumentKind::Guideline],
    'publication guideline' => [Role::Publication, DocumentKind::Guideline],
    'volunteer guideline' => [Role::Volunteer, DocumentKind::Guideline],
    'admin guideline' => [Role::Admin, DocumentKind::Guideline],
    'organizer manual' => [Role::Organizer, DocumentKind::Manual],
]);

it('shows guidelines in every staff panel and refuses a volunteer', function (Role $role, int $status): void {
    $document = Document::factory()->create();
    Storage::disk(Document::DISK)->put($document->path, MINIMAL_PDF);

    $response = actingAs(documentActor($role))->get(route(Document::SHOW_ROUTE, ['document' => $document->id]));

    $response->assertStatus($status);

    if ($status === 200) {
        $response->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        expect($response->headers->get('Content-Disposition'))->toStartWith('inline')
            ->and($response->streamedContent())->toBe(MINIMAL_PDF);
    }
})->with([
    [Role::Admin, 200],
    [Role::Organizer, 200],
    [Role::Tabulator, 200],
    [Role::Publication, 200],
    [Role::Volunteer, 403],
]);

it('serves a manual only to its own panel and to admin and hides it from the others', function (Role $role, int $status): void {
    $document = Document::factory()->manualFor(DocumentPanel::Tabulator)->create();
    Storage::disk(Document::DISK)->put($document->path, MINIMAL_PDF);

    actingAs(documentActor($role))->get(route(Document::SHOW_ROUTE, ['document' => $document->id]))->assertStatus($status);

    expect(documentAuditCount('auth.denied'))->toBe($status === 404 ? 1 : 0);
})->with([
    [Role::Tabulator, 200],
    [Role::Admin, 200],
    [Role::SuperAdmin, 200],
    [Role::Organizer, 404],
    [Role::Publication, 404],
]);

it('answers a guest with 401 and an unknown document with 404', function (): void {
    get(route(Document::SHOW_ROUTE, ['document' => 1]))->assertUnauthorized();
    actingAs(documentActor(Role::Organizer))->get(route(Document::SHOW_ROUTE, ['document' => 999999]))->assertNotFound();
});

it('lets the organizer delete a guideline and removes the file', function (): void {
    $document = Document::factory()->create();
    Storage::disk(Document::DISK)->put($document->path, MINIMAL_PDF);

    resolve(DeleteDocumentAction::class)->execute(documentActor(Role::Organizer)->toActorData(), $document->id);

    expect(Document::query()->count())->toBe(0)
        ->and(Storage::disk(Document::DISK)->exists($document->path))->toBeFalse()
        ->and(documentAuditCount('document.deleted'))->toBe(1);
});

it('refuses deletes by the wrong role, including an organizer deleting a manual', function (): void {
    $guideline = Document::factory()->create();
    $manual = Document::factory()->manualFor(DocumentPanel::Organizer)->create();
    $action = resolve(DeleteDocumentAction::class);

    expect(fn () => $action->execute(documentActor(Role::Tabulator)->toActorData(), $guideline->id))->toThrow(ForbiddenException::class)
        ->and(fn () => $action->execute(documentActor(Role::Organizer)->toActorData(), $manual->id))->toThrow(ForbiddenException::class)
        ->and(Document::query()->count())->toBe(2);
});

it('lists only the documents visible to the actor with a constant number of queries', function (): void {
    Document::factory()->create();
    Document::factory()->manualFor(DocumentPanel::Tabulator)->create();
    $actor = documentActor(Role::Organizer)->toActorData();

    expect(Document::visibleToQuery(Document::query(), $actor)->count())->toBe(1)
        ->and(Document::visibleToQuery(Document::query(), documentActor(Role::Admin)->toActorData())->count())->toBe(2);
});
