<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/**
 * @return list<string>
 */
function mysqlReservedAliases(): array
{
    return [
        'accessible', 'add', 'all', 'analyze', 'asc', 'before', 'between', 'both', 'call', 'change', 'column',
        'condition', 'constraint', 'cume_dist', 'database', 'databases', 'delayed', 'dense_rank', 'desc',
        'describe', 'distinct', 'distinctrow', 'div', 'dual', 'each', 'else', 'empty', 'except', 'exists',
        'explain', 'false', 'fetch', 'first_value', 'float', 'for', 'force', 'foreign', 'from', 'fulltext',
        'function', 'generated', 'grant', 'group', 'grouping', 'groups', 'having', 'high_priority', 'if',
        'ignore', 'in', 'index', 'infile', 'inner', 'interval', 'into', 'is', 'join', 'json_table', 'key',
        'keys', 'kill', 'lag', 'last_value', 'lateral', 'lead', 'leading', 'leave', 'left', 'like', 'limit',
        'lock', 'low_priority', 'match', 'maxvalue', 'mod', 'natural', 'not', 'nth_value', 'ntile', 'null',
        'of', 'on', 'option', 'optionally', 'or', 'order', 'out', 'outer', 'over', 'partition',
        'percent_rank', 'primary', 'procedure', 'range', 'rank', 'read', 'recursive', 'references', 'regexp',
        'release', 'rename', 'replace', 'require', 'restrict', 'return', 'revoke', 'right', 'rlike', 'row',
        'row_number', 'rows', 'schema', 'select', 'set', 'show', 'signal', 'spatial', 'system', 'table',
        'then', 'to', 'trigger', 'true', 'undo', 'union', 'unique', 'unlock', 'update', 'usage', 'use',
        'using', 'values', 'when', 'where', 'while', 'window', 'with', 'write', 'xor',
    ];
}

/**
 * @return list<string>
 */
function rawSqlReservedAliases(string $contents): array
{
    $reserved = mysqlReservedAliases();
    $found = [];

    foreach (explode("\n", $contents) as $number => $line) {
        if (preg_match_all('/([\'"])((?:(?!\1).)*)\1/', $line, $literals, PREG_SET_ORDER) < 1) {
            continue;
        }

        foreach ($literals as $literal) {
            if (preg_match('/\b(count|sum|min|max|avg)\s*\(|\bselect\s|\bcase\s+when\b|\bfrom\s/i', $literal[2]) !== 1) {
                continue;
            }

            preg_match_all('/\bas\s+`?([A-Za-z_][A-Za-z0-9_]*)`?\b/i', $literal[2], $aliases);

            foreach ($aliases[1] as $alias) {
                if (in_array(strtolower($alias), $reserved, true)) {
                    $found[] = 'line '.($number + 1).' uses the reserved word "'.$alias.'"';
                }
            }
        }
    }

    return $found;
}

it('recognises a MySQL reserved word used as an alias in raw SQL and accepts a safe one', function (): void {
    $bad = "->selectRaw('count(case when reserved_at is null then 1 end) as delayed, min(id) as oldest')";
    $good = "->selectRaw('count(case when reserved_at is null then 1 end) as delayed_jobs, min(id) as oldest')";

    expect(rawSqlReservedAliases($bad))->toBe(['line 1 uses the reserved word "delayed"']);
    expect(rawSqlReservedAliases($good))->toBe([]);
    expect(rawSqlReservedAliases("use App\\Foo as Group;\n"))->toBe([]);
});

it('uses no MySQL reserved word as an alias in raw SQL, which SQLite accepts and MySQL refuses', function (): void {
    $root = dirname(__DIR__, 2);

    $files = Finder::create()
        ->files()
        ->in([$root.'/app', $root.'/database'])
        ->name('*.php')
        ->notPath('/(^|\/)Tests(\/|$)/')
        ->notPath('/(^|\/)factories(\/|$)/');

    $offences = [];

    foreach ($files as $file) {
        foreach (rawSqlReservedAliases($file->getContents()) as $offence) {
            $offences[] = $file->getRelativePathname().' '.$offence;
        }
    }

    expect($offences)->toBe([]);
});
