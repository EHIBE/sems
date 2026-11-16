<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\Models\User;
use App\Filament\Components\Concerns\CurrentActor;
use App\Filament\Components\Notification\AccountFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * @property Schema $form
 */
abstract class ChangePasswordPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Accounts;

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
            Section::make('Your password')
                ->description('Confirm who you are with the current password before choosing a new one.')
                ->icon(Heroicon::OutlinedLockClosed)
                ->columns(2)
                ->schema([
                    TextInput::make('current_password')
                        ->label('Current password')
                        ->prefixIcon(Heroicon::OutlinedKey)
                        ->password()
                        ->revealable()
                        ->autocomplete('current-password')
                        ->required()
                        ->maxLength(255)
                        ->dehydrated()
                        ->columnSpanFull(),
                ]),
            Section::make('New password')
                ->description('Use a long phrase that mixes upper and lower case letters, numbers and symbols. It must differ from the current password and from passwords known to be leaked.')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->columns(2)
                ->schema([
                    TextInput::make('password')
                        ->label('New password')
                        ->prefixIcon(Heroicon::OutlinedLockClosed)
                        ->helperText('Other sessions sign out when the password changes.')
                        ->password()
                        ->revealable()
                        ->autocomplete('new-password')
                        ->required()
                        ->maxLength(255)
                        ->same('password_confirmation')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('password_confirmation')
                        ->label('Confirm the new password')
                        ->prefixIcon(Heroicon::OutlinedLockClosed)
                        ->helperText('Type the new password again.')
                        ->password()
                        ->revealable()
                        ->autocomplete('new-password')
                        ->required()
                        ->maxLength(255)
                        ->dehydrated(false)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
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
