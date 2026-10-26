<?php

declare(strict_types=1);

it('draws done, current and future checkpoints with text, shape and the current step marked', /** @param list<string> $statuses */ function (int $current, array $statuses): void {
    $html = view('filament.components.result-path', ['current' => $current])->render();

    preg_match_all('/data-step-status="(\w+)"/', $html, $matches);

    expect($matches[1])->toBe($statuses)
        ->and($html)->toContain('<ol')
        ->and($html)->toContain('Sent')
        ->and($html)->toContain('Verified')
        ->and($html)->toContain('Released')
        ->and(substr_count($html, 'aria-current="step"'))->toBe($current <= 3 ? 1 : 0)
        ->and($html)->not->toContain('text-[#d99625]')
        ->and($html)->not->toContain('text-[var(--sems-lead)]')
        ->and($html)->not->toMatch('/\[#[0-9a-fA-F]{3,8}\]/');
})->with([
    'waiting for verification' => [2, ['done', 'active', 'next']],
    'waiting for release' => [3, ['done', 'done', 'active']],
    'released' => [4, ['done', 'done', 'done']],
]);
