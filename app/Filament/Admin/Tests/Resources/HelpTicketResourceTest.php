<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Models\HelpTicket;
use App\Filament\Admin\Resources\HelpDesk\Pages\ListHelpTickets as AdminListHelpTickets;
use App\Filament\Organizer\Resources\HelpDesk\Pages\ListHelpTickets as OrganizerListHelpTickets;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('lets the admin see every ticket, reply and close', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(User::factory()->admin()->create());
    $ticket = HelpTicket::factory()->create();

    Livewire::test(AdminListHelpTickets::class)
        ->assertCanSeeTableRecords([$ticket])
        ->assertActionHidden('openTicket')
        ->callTableAction('reply', $ticket, ['reply' => 'Please refresh.'])
        ->callTableAction('close', $ticket);

    expect($ticket->refresh()->status)->toBe(TicketStatus::Closed)
        ->and($ticket->reply)->toBe('Please refresh.');
});

it('lets staff open a ticket and see only their own with the reply', function (): void {
    Filament::setCurrentPanel('organizer');
    $organizer = User::factory()->organizer()->create();
    actingAs($organizer);
    $mine = HelpTicket::factory()->answered()->create(['requester_id' => $organizer->id]);
    $other = HelpTicket::factory()->create();

    Livewire::test(OrganizerListHelpTickets::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$other])
        ->assertTableActionHidden('reply', $mine)
        ->callAction('openTicket', ['subject' => 'Need a hand', 'message' => 'Where is the TV page?'])
        ->assertNotified();

    expect(HelpTicket::query()->where('requester_id', $organizer->id)->count())->toBe(2);
});
