<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Settings\Actions\UploadDocumentAction;
use App\Features\Settings\DTOs\UploadDocumentData;
use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;
use App\Features\Settings\Models\Document;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

abstract class ListDocumentsBase extends ListRecords
{
    public function getSubheading(): string|Htmlable|null
    {
        return 'Guidelines are shared by the organizers with every panel. Manuals are shown only in the panel they were made for.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $isAdmin = PanelActor::current()->hasRole(Role::Admin);

        return [
            Action::make('upload')
                ->label($isAdmin ? 'Upload manual' : 'Upload guideline')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->visible(fn (): bool => Gate::allows('upload', [Document::class, $isAdmin ? DocumentKind::Manual : DocumentKind::Guideline]))
                ->schema(Document::getForm($isAdmin))
                ->action(function (array $data, UploadDocumentAction $upload) use ($isAdmin): void {
                    $file = is_array($data['file'] ?? null) ? reset($data['file']) : ($data['file'] ?? null);

                    try {
                        $upload->execute(PanelActor::current(), new UploadDocumentData(
                            $isAdmin ? DocumentKind::Manual : DocumentKind::Guideline,
                            is_string($data['panel'] ?? null) ? DocumentPanel::tryFrom($data['panel']) : null,
                            is_string($data['title'] ?? null) ? $data['title'] : '',
                            $file instanceof TemporaryUploadedFile ? $file->getRealPath() : '',
                            $file instanceof TemporaryUploadedFile ? $file->getClientOriginalName() : '',
                        ));
                    } catch (ProblemException $problemException) {
                        ProblemNotification::make($problemException)->send();

                        return;
                    } finally {
                        if ($file instanceof TemporaryUploadedFile) {
                            $file->delete();
                        }
                    }

                    Notification::make()->success()->title('Document uploaded')->send();
                }),
        ];
    }
}
