<?php

/**
 * Migration integrity guardrails.
 *
 * Both rules below encode a defect that reached `main` and stayed invisible for
 * eleven weeks. SQLite forgives what PostgreSQL does not: it resolves a foreign
 * key lazily and treats a double-quoted identifier that does not exist as a
 * string literal. The whole suite passed locally — 816 tests — while no fresh
 * PostgreSQL database could be created at all, and CI's PostgreSQL job had been
 * red since 28 September 2026.
 *
 * These rules read the migration files as text instead of booting a database, so
 * they cannot themselves be masked by a driver, and they cost nothing to run.
 * See docs/11-PROJECT-STATUS.md §3.1 for the incidents that produced them.
 */

/**
 * Migration paths in the order Laravel runs them: filename ascending.
 *
 * @return list<string>
 */
function eliteMigrationFiles(): array
{
    $files = glob(__DIR__.'/../../database/migrations/*.php') ?: [];
    sort($files);

    return array_values($files);
}

/** The name Laravel records for a migration file. */
function eliteMigrationName(string $file): string
{
    return basename($file, '.php');
}

/**
 * Tables this migration's source creates.
 *
 * @return list<string>
 */
function eliteMigrationCreates(string $source): array
{
    preg_match_all("/Schema::create\(\s*['\"]([a-z0-9_]+)['\"]/", $source, $matches);

    return $matches[1];
}

/**
 * Every foreign-key target in this migration's source, with its line number.
 *
 * Only explicit targets are collected: `constrained()` with no argument derives
 * the table from the column name, and a comment saying "no ->constrained()
 * intentionally" must not be mistaken for a constraint.
 *
 * @return list<array{table: string, line: int}>
 */
function eliteMigrationReferences(string $source): array
{
    $references = [];

    foreach (
        [
            "/->on\(\s*['\"]([a-z0-9_]+)['\"]/",
            "/->constrained\(\s*['\"]([a-z0-9_]+)['\"]/",
        ] as $pattern
    ) {
        preg_match_all($pattern, $source, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[1] as [$table, $offset]) {
            $references[] = [
                'table' => $table,
                'line' => substr_count(substr($source, 0, (int) $offset), "\n") + 1,
            ];
        }
    }

    return $references;
}

/**
 * Each Schema::create body, brace-matched, so a rule can reason about one table.
 *
 * @return list<array{table: string, body: string}>
 */
function eliteMigrationCreateBodies(string $source): array
{
    preg_match_all(
        "/Schema::create\(\s*['\"]([a-z0-9_]+)['\"]\s*,\s*function[^{]*\{/",
        $source,
        $matches,
        PREG_OFFSET_CAPTURE,
    );

    $bodies = [];

    foreach ($matches[0] as $index => [$_, $offset]) {
        $start = (int) $offset + strlen($matches[0][$index][0]);
        $depth = 1;
        $cursor = $start;

        while ($cursor < strlen($source) && $depth > 0) {
            $depth += match ($source[$cursor]) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };
            $cursor++;
        }

        $bodies[] = [
            'table' => $matches[1][$index][0],
            'body' => substr($source, $start, $cursor - $start),
        ];
    }

    return $bodies;
}

it('never references a table that a later migration creates', function (): void {
    $files = eliteMigrationFiles();

    $order = [];
    $creators = [];

    foreach ($files as $index => $file) {
        $order[eliteMigrationName($file)] = $index;

        foreach (eliteMigrationCreates((string) file_get_contents($file)) as $table) {
            $creators[$table] ??= eliteMigrationName($file);
        }
    }

    $violations = [];

    foreach ($files as $file) {
        $name = eliteMigrationName($file);

        foreach (eliteMigrationReferences((string) file_get_contents($file)) as $reference) {
            $creator = $creators[$reference['table']] ?? null;

            // Same-file references are fine: that migration's own statements run
            // in order. It is a *later file* that PostgreSQL will refuse.
            if ($creator === null || $creator === $name) {
                continue;
            }

            if ($order[$creator] > $order[$name]) {
                $violations[] = sprintf(
                    '%s:%d references "%s", created by the later %s — PostgreSQL validates a foreign key at creation, so this aborts the whole run.',
                    $name,
                    $reference['line'],
                    $reference['table'],
                    $creator,
                );
            }
        }
    }

    expect($violations)->toBe([]);
});

it('never lets a table reference itself before its own primary key', function (): void {
    $violations = [];

    foreach (eliteMigrationFiles() as $file) {
        $name = eliteMigrationName($file);
        $source = (string) file_get_contents($file);

        foreach (eliteMigrationCreateBodies($source) as $create) {
            $selfReference = null;

            foreach (eliteMigrationReferences($create['body']) as $reference) {
                if ($reference['table'] === $create['table']) {
                    $selfReference = $reference;

                    break;
                }
            }

            if ($selfReference === null) {
                continue;
            }

            // A column-level ->primary() only sets an attribute; Laravel turns it
            // into a command in addFluentCommands(), which appends *after* the
            // foreign keys, and PostgreSQL compiles it into a separate
            // `alter table ... add primary key`. The self-reference would
            // therefore be validated before the key it points at exists.
            $body = substr($create['body'], 0, (int) strpos($create['body'], $selfReference['table']));
            $declaredEarly = preg_match("/->id\(\)|->primary\(\s*['\"]/", $body) === 1;

            if (! $declaredEarly) {
                $violations[] = sprintf(
                    '%s: `%s` references itself, but its primary key is declared below that reference (or as ->primary() on the column). Declare it as primary(\'id\') above the foreign keys.',
                    $name,
                    $create['table'],
                );
            }
        }
    }

    expect($violations)->toBe([]);
});
