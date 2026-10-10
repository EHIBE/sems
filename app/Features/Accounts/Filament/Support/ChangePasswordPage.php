<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Support;

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/**
 * @property Schema $form
 */
abstract class ChangePasswordPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Change password';

    protected static ?string $title = 'Change password';

    protected static ?string $slug = 'change-password';

    protected static ?int $navigationSort = 100;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('current_password')
                ->label('Current password')
                ->password()
                ->revealable()
                ->autocomplete('current-password')
                ->required()
                ->maxLength(255)
                ->dehydrated(),
            TextInput::make('password')
                ->label('New password')
                ->password()
                ->revealable()
                ->autocomplete('new-password')
                ->required()
                ->maxLength(255)
                ->same('password_confirmation'),
            TextInput::make('password_confirmation')
                ->label('Confirm the new password')
                ->password()
                ->revealable()
                ->autocomplete('new-password')
                ->required()
                ->maxLength(255)
                ->dehydrated(false),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Change password')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        try {
            app(ChangePasswordAction::class)->execute(CurrentActor::data(), new ChangePasswordData(
                is_string($data['current_password'] ?? null) ? $data['current_password'] : '',
                is_string($data['password'] ?? null) ? $data['password'] : '',
                keepSessionId: session()->getId(),
            ));
        } catch (ValidationException $validationException) {
            throw AccountFeedback::formErrors($validationException);
        }

        $actor = CurrentActor::data();

        session()->put([
            'password_hash_'.Filament::getAuthGuard() => User::query()->findOrFail($actor->id)->password,
        ]);

        $this->data = [];

        Notification::make()->success()->title('Password changed')->send();

        $this->redirect(Filament::getUrl());
    }
}
