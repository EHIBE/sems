<?php

declare(strict_types=1);

use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Enums\RecipientGroup;
use App\Features\Notifications\Support\Composers\HelpDeskComposer;
use App\Features\Settings\Events\HelpTicketAnswered;
use App\Features\Settings\Events\HelpTicketOpened;
use Database\Factories\UserFactory;

it('notifies the administrators when a ticket is opened', function (): void {
    $admin = UserFactory::new()->admin()->createOne();

    $plans = resolve(HelpDeskComposer::class)->opened(new HelpTicketOpened(5, 'Ana', 'organizer', 'Cannot sign in'));

    expect($plans)->toHaveCount(1)
        ->and($plans[0]->message->type)->toBe(NotificationType::HelpTicketOpened)
        ->and($plans[0]->audience->group)->toBe(RecipientGroup::Admin)
        ->and($plans[0]->audience->userIds)->toBe([$admin->id])
        ->and($plans[0]->message->url)->toEndWith('/admin/help-desk');
});

it('notifies only the requester when a ticket is answered', function (): void {
    $requester = UserFactory::new()->tabulator()->createOne();
    UserFactory::new()->tabulator()->createOne();

    $plans = resolve(HelpDeskComposer::class)->answered(new HelpTicketAnswered(5, $requester->id, 'tabulator', 'Cannot sign in'));

    expect($plans)->toHaveCount(1)
        ->and($plans[0]->audience->userIds)->toBe([$requester->id])
        ->and($plans[0]->message->url)->toEndWith('/tabulator/help-desk');
});
