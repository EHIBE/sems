<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Models\HelpTicket;
use App\Filament\Admin\Resources\HelpDesk\Pages\ListHelpTickets as AdminListHelpTickets;
use App\Filament\Organizer\Resources\HelpDesk\Pages\ListHelpTickets as OrganizerListHelpTickets;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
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

it('shows which admin answered each ticket to admins and to the requester', function (): void {
    $admin = User::factory()->admin()->create(['name' => 'Desk Admin']);
    $formerAdmin = User::factory()->admin()->create(['name' => 'Gone Admin']);
    $organizer = User::factory()->organizer()->create();
    $answered = HelpTicket::factory()->answered()->create(['requester_id' => $organizer->id, 'replied_by' => $admin->id]);
    $byFormerAdmin = HelpTicket::factory()->answered()->create(['requester_id' => $organizer->id, 'replied_by' => $formerAdmin->id]);
    $open = HelpTicket::factory()->create(['requester_id' => $organizer->id]);
    $formerAdmin->delete();

    Filament::setCurrentPanel('admin');
    actingAs($admin);
    Livewire::test(AdminListHelpTickets::class)
        ->assertTableColumnStateSet('replier_name', 'Desk Admin', $answered)
        ->assertTableColumnStateSet('replier_name', 'Former admin', $byFormerAdmin)
        ->assertTableColumnStateSet('replier_name', 'Not answered yet', $open);

    Filament::setCurrentPanel('organizer');
    actingAs($organizer);
    Livewire::test(OrganizerListHelpTickets::class)
        ->assertTableColumnStateSet('replier_name', 'Desk Admin', $answered)
        ->assertDontSee($admin->email);
});

it('reads the answering admin names in the same query as the tickets', function (): void {
    $admin = User::factory()->admin()->create();
    HelpTicket::factory()->answered()->count(5)->create(['replied_by' => $admin->id]);

    DB::enableQueryLog();
    $labels = HelpTicket::withReplierNameQuery(HelpTicket::query())->get()->map(fn (HelpTicket $ticket): string => $ticket->answeredByLabel());

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and($labels->unique()->all())->toBe([$admin->name]);
});
