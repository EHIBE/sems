<?php

declare(strict_types=1);

use App\Features\Notifications\DTOs\Audience;
use App\Features\Notifications\Enums\RecipientGroup;
use App\Features\Notifications\Support\SummaryText;
use App\Shared\Authorization\Role;

it('is empty when it names nobody', function (): void {
    expect(new Audience(RecipientGroup::Tabulator)->isEmpty())->toBeTrue();
    expect(new Audience(RecipientGroup::Tabulator, [1])->isEmpty())->toBeFalse();
    expect(new Audience(RecipientGroup::Judge)->isEmpty())->toBeTrue();
    expect(new Audience(RecipientGroup::Judge, [], [9])->isEmpty())->toBeFalse();
    expect(new Audience(RecipientGroup::AssignedJudges, [4], [])->isEmpty())->toBeTrue();
});

it('maps the staff groups to their role and nothing else', function (): void {
    expect(RecipientGroup::Organizer->staffRole())->toBe(Role::Organizer);
    expect(RecipientGroup::Tabulator->staffRole())->toBe(Role::Tabulator);
    expect(RecipientGroup::Publication->staffRole())->toBe(Role::Publication);
    expect(RecipientGroup::Admin->staffRole())->toBe(Role::Admin);
    expect(RecipientGroup::Volunteer->staffRole())->toBeNull();
    expect(RecipientGroup::AssignedVolunteers->isStaff())->toBeFalse();
    expect(RecipientGroup::Judge->isJudge())->toBeTrue();
    expect(RecipientGroup::AssignedJudges->isJudge())->toBeTrue();
    expect(RecipientGroup::Tabulator->isJudge())->toBeFalse();
});

it('names the scope of a result', function (): void {
    expect(SummaryText::scope(null))->toBe('final ranking');
    expect(SummaryText::scope(7))->toBe('round result');
});

it('cuts an excerpt at a limit and marks the cut', function (): void {
    expect(SummaryText::excerpt("a short\nreason", 50))->toBe('a short reason');
    expect(SummaryText::excerpt(str_repeat('abcdefghij', 10), 20))->toBe('abcdefghijabcdefg...');
    expect(mb_strlen(SummaryText::excerpt(str_repeat('abcdefghij', 10), 20)))->toBe(20);
});

it('counts with the right noun', function (): void {
    expect(SummaryText::count(1, 'result', 'results'))->toBe('1 result');
    expect(SummaryText::count(0, 'result', 'results'))->toBe('0 results');
    expect(SummaryText::count(3, 'result', 'results'))->toBe('3 results');
});
