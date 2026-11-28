/**
 * Akses teks terjemahan dari sisi klien.
 *
 * Server mengirim subset kunci (window.i18n) sebagai JSON pada layout.
 * Tidak ada string tampilan yang ditulis di berkas JS ini.
 */

function dictionary() {
    return window.i18n ?? {};
}

function lookup(key) {
    let value = dictionary();

    for (const segment of key.split('.')) {
        if (value === null || typeof value !== 'object' || !(segment in value)) {
            return null;
        }
        value = value[segment];
    }

    return typeof value === 'string' ? value : null;
}

function humanize(key) {
    const last = key.split('.').pop() ?? '';

    return last.replace(/_/g, ' ');
}

function interpolate(template, replacements) {
    return template.replace(/:(\w+)/g, (match, name) =>
        Object.prototype.hasOwnProperty.call(replacements, name)
            ? String(replacements[name])
            : match
    );
}

/**
 * Terjemahan untuk kunci. Kunci yang hilang dicatat di log dan tidak pernah
 * tampil apa adanya ke pengguna.
 */
export function t(key, replacements = {}) {
    const value = lookup(key);

    if (value === null) {
        console.warn(`[i18n] kunci terjemahan hilang: ${key}`);

        return humanize(key);
    }

    return interpolate(value, replacements);
}

/** Zona waktu tampil yang ditetapkan server (bukan zona browser). */
export function timezone() {
    return window.i18n?.timezone ?? 'Asia/Jakarta';
}

/** Bahasa aktif yang ditetapkan server. */
export function locale() {
    return window.i18n?.locale ?? 'id';
}
