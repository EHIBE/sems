<?php

declare(strict_types=1);

use Tests\Architecture\ClassRules;

it('keeps every action final, named Action, with one public execute method', function (): void {
    expect(ClassRules::actions())->toBe([]);
});

it('keeps every pure engine final with one public execute method', function (): void {
    expect(ClassRules::engines())->toBe([]);
});

it('keeps every api controller final and invokable', function (): void {
    expect(ClassRules::controllers())->toBe([]);
});

it('dispatches every domain event after commit', function (): void {
    expect(ClassRules::events())->toBe([]);
});

it('queues every listener', function (): void {
    expect(ClassRules::listeners())->toBe([]);
});

it('keeps every data transfer object final and readonly', function (): void {
    expect(ClassRules::dataTransferObjects())->toBe([]);
});

it('keeps concrete feature and shared classes final', function (): void {
    expect(ClassRules::finalClasses())->toBe([]);
});

it('lists every feature provider in bootstrap providers', function (): void {
    expect(ClassRules::unregisteredProviders())->toBe([]);
});

it('keeps the horizontal layer folders empty', function (): void {
    expect(ClassRules::forbiddenGlobalFolders())->toBe([]);
});

it('keeps tests out of the folders panel discovery loads', function (): void {
    expect(ClassRules::testsInDiscoveredPanelFolders())->toBe([]);
});
