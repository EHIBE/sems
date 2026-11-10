<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Illuminate\Support\Facades\File;

use function Pest\Laravel\get;

/**
 * @return array<int, string>
 */
function panelFolderClasses(string $folder, string $kind): array
{
    $root = app_path('Filament/'.$folder.'/'.$kind);
    $classes = [];

    foreach (is_dir($root) ? File::allFiles($root) : [] as $file) {
        $relative = substr($file->getRelativePathname(), 0, -4);
        $class = 'App\\Filament\\'.$folder.'\\'.$kind.'\\'.strtr($relative, '/', '\\');

        if (class_exists($class) && ! new ReflectionClass($class)->isAbstract()) {
            $classes[] = $class;
        }
    }

    return $classes;
}

it('loads into each panel exactly the resources kept in that panel folder', function (string $panel, string $folder): void {
    $resources = array_values(array_filter(panelFolderClasses($folder, 'Resources'), fn (string $class): bool => str_ends_with($class, 'Resource')));

    expect(array_values(Filament::getPanel($panel)->getResources()))->toEqualCanonicalizing($resources);
})->with([['admin', 'Admin'], ['organizer', 'Organizer'], ['tabulator', 'Tabulator'], ['publication', 'Publication']]);

it('loads into each panel the pages kept in that panel folder and none of another panel', function (string $panel, string $folder): void {
    $pages = Filament::getPanel($panel)->getPages();

    expect($pages)->toContain(...panelFolderClasses($folder, 'Pages'));

    foreach (array_diff(['Admin', 'Organizer', 'Tabulator', 'Publication'], [$folder]) as $other) {
        expect($pages)->not->toContain(...panelFolderClasses($other, 'Pages'));
    }
})->with([['admin', 'Admin'], ['organizer', 'Organizer'], ['tabulator', 'Tabulator'], ['publication', 'Publication']]);

it('boots every real panel on its own path', function (string $path): void {
    get('/'.$path.'/login')->assertOk();
})->with(['admin', 'organizer', 'tabulator', 'publication']);

it('keeps the panel behind its own login and sends guests there', function (string $path): void {
    get('/'.$path)->assertRedirect('/'.$path.'/login');
})->with(['admin', 'organizer', 'tabulator', 'publication']);
