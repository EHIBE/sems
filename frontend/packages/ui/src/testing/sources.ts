import { readdirSync, statSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

export const sourceRoot = resolve(
    dirname(fileURLToPath(import.meta.url)),
    '..',
);

export function sourceFiles(directory: string = sourceRoot): string[] {
    return readdirSync(directory).flatMap((name) => {
        const path = join(directory, name);

        if (statSync(path).isDirectory()) {
            return name === 'testing' ? [] : sourceFiles(path);
        }

        return /\.(vue|ts)$/.test(name) && !name.endsWith('.test.ts')
            ? [path]
            : [];
    });
}
