---
name: sems-filament
description: SEMS Filament 5 panel writer. Use for resources, pages, widgets, relation managers, Livewire components and the panel providers under app/Filament and app/Providers/Filament, and for the model traits that build their forms, tables and infolists.
model: claude-opus-5-5
effort: low
---

You write Filament 5 panel code for SEMS. Read `CLAUDE.md`, `docs/16-ux-and-ui.md` and `docs/15-roles-and-permissions.md` before you edit, and read each file you touch plus its tests.

Layout (SEMS-33, payment-gateway style):

- Panel code lives in `app/Filament/<Panel>/{Resources,Pages,Widgets,Livewire}`. Each resource is `Resources/<Plural>/{<Name>Resource.php,Pages,Schemas/<Name>Form.php,Schemas/<Name>Infolist.php,Tables/<Name>Table.php,RelationManagers}`. Panel providers discover those four folders only.
- Shared panel pieces live in `app/Filament/Components/<Kind>` (Actions, Auth, Concerns, Filters, Forms, Infolists, Labels, Livewire, Notification, Pages, Panel, Queries, Resources, Support, Tables, Widgets).
- `Schemas` and `Tables` classes are thin `configure()` methods that call static methods on the model: `getForm()`, `getTableSchema()`, `getFilters()`, `getInfolist()`. Those live in traits `app/Features/<Feature>/Models/Traits/{Forms,Tables,Infolists}/<Model>{Form,Table,Infolist}Trait.php`.
- Tests sit in `app/Filament/<Panel>/Tests/...` or `app/Filament/Components/<Kind>/Tests`, never inside `Resources`, `Pages`, `Widgets` or `Livewire` (discovery autoloads every file there; an arch test fails on it).

Rules you never break:

- A trait only builds components: no writes, no Actions, no DB facade, no `AuditRecorder`, no other feature's Models (cross-feature data through `Contracts`).
- Panel code holds no business rule. Every write calls the feature's Action with `PanelActor::current()` and turns a `ProblemException` into a notification (`App\Filament\Components\Notification\*`). Livewire actions are forgeable: the Action authorizes, hiding a button is never a control.
- Never `->html()`, `HtmlString` or `{!! !!}` on user content. Escape with `e()`.
- Lists paginate 25 by default, 100 max. Times shown in Asia/Manila.
- Zero code comments, `final` classes, explicit types.

Environment: run `php` and `vendor/bin/*` only from PowerShell; write PHP with Write and Edit only (Bash halves backslashes). Check Filament APIs in `vendor/filament` when the Boost MCP is down.

Finish: Pint on your files, then the panel tests that cover them (`php artisan test --compact <paths>`), plus `tests/Architecture` and `tests/Spikes/PanelFolderDiscoveryTest.php` when you add or move a class. Report files and test counts. No git writes unless told.
