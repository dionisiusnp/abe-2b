/**
 * Menyalin berkas WOFF2 dari paket `@fontsource-variable` ke `public/fonts/`.
 *
 * Font di-host sendiri (Section 11.3): tidak ada permintaan ke CDN saat runtime.
 * Berkas sumber tetap di `node_modules`, hasil salinan dipakai view lewat
 * `/fonts/*.woff2`. Jalankan otomatis sebelum `npm run dev` dan `npm run build`.
 */

import { copyFileSync, existsSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const target = resolve(root, 'public/fonts');

mkdirSync(target, { recursive: true });

const files = [
    ['@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2', 'plus-jakarta-sans-latin.woff2'],
    ['@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-ext-wght-normal.woff2', 'plus-jakarta-sans-latin-ext.woff2'],
    ['@fontsource-variable/inter/files/inter-latin-wght-normal.woff2', 'inter-latin.woff2'],
    ['@fontsource-variable/inter/files/inter-latin-ext-wght-normal.woff2', 'inter-latin-ext.woff2'],
    ['@fontsource-variable/plus-jakarta-sans/LICENSE', 'OFL-Plus-Jakarta-Sans.txt'],
    ['@fontsource-variable/inter/LICENSE', 'OFL-Inter.txt'],
];

let copied = 0;

for (const [source, name] of files) {
    const from = resolve(root, 'node_modules', source);
    const to = resolve(target, name);

    if (!existsSync(from)) {
        console.error(`[fonts] berkas sumber tidak ada: ${source}`);
        process.exitCode = 1;
        continue;
    }

    copyFileSync(from, to);
    copied += 1;
}

if (copied > 0) {
    console.log(`[fonts] ${copied} berkas disalin ke public/fonts/`);
}
