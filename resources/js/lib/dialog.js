/**
 * Satu-satunya pintu SweetAlert2 (Section 11.6.A).
 *
 * Blade dan modul lain tidak memanggil Swal.fire langsung; semuanya lewat
 * helper ini supaya tema, antrian toast, dan aturan konfirmasi seragam.
 */

import Swal from 'sweetalert2';
import { t } from './i18n';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Satu popup dalam satu waktu: SweetAlert2 memakai instance tunggal. */
let dialogOpen = false;
let activeToast = null;
const dialogWaiters = [];
const toastQueue = [];

function whenDialogClosed() {
    if (!dialogOpen) {
        return Promise.resolve();
    }

    return new Promise((resolve) => dialogWaiters.push(resolve));
}

function releaseDialogWaiters() {
    while (dialogWaiters.length > 0) {
        dialogWaiters.shift()();
    }
}

function baseOptions() {
    return {
        buttonsStyling: false,
        reverseButtons: true,
        width: 'min(92vw, 420px)',
        showClass: reducedMotion ? { popup: '' } : undefined,
        hideClass: reducedMotion ? { popup: '' } : undefined,
        customClass: {
            popup: 'dialog',
            title: 'dialog__title',
            htmlContainer: 'dialog__text',
            confirmButton: 'btn',
            cancelButton: 'btn btn--secondary',
            icon: 'dialog__icon',
            input: 'dialog__input',
        },
    };
}

function runNextToast() {
    if (dialogOpen || activeToast || toastQueue.length === 0) {
        return;
    }

    const job = toastQueue.shift();
    const persistent = job.options.type === 'error' || job.options.persistent === true;
    const timer = persistent ? undefined : 5000;

    activeToast = { error: persistent };

    Swal.fire({
        ...baseOptions(),
        position: 'top-end',
        width: 360,
        toast: true,
        timer,
        timerProgressBar: timer !== undefined,
        showConfirmButton: persistent,
        confirmButtonText: job.options.confirmText ?? t('ui.actions.close'),
        customClass: {
            popup: 'toast',
            title: 'toast__title',
            htmlContainer: 'toast__text',
            confirmButton: 'btn btn--secondary btn--sm',
        },
        icon: job.options.type,
        title: job.options.title,
        text: job.options.text,
        didOpen: job.options.onOpen,
        didClose: () => {
            activeToast = null;
            runNextToast();
        },
    }).then((result) => {
        if (result.isConfirmed && job.options.onConfirm) {
            job.options.onConfirm();
        }
    });
}

function enqueueToast(options) {
    // Toast error menggantikan toast non-error yang sedang tampil.
    if (options.type === 'error' && activeToast && !activeToast.error) {
        toastQueue.unshift(options);
        Swal.close();

        return;
    }

    toastQueue.push(options);
    runNextToast();
}

function openDialog(options) {
    dialogOpen = true;

    return Swal.fire({ ...baseOptions(), ...options }).finally(() => {
        dialogOpen = false;
        releaseDialogWaiters();
        runNextToast();
    });
}

/**
 * Konfirmasi aksi.
 *
 * @param {object} options
 * @param {string} options.title Judul dialog.
 * @param {string} [options.text] Satu kalimat akibat aksi.
 * @param {string} [options.confirmText] Label tombol konfirmasi.
 * @param {boolean} [options.danger] true untuk aksi destruktif (tombol merah, fokus awal di Batal).
 * @param {string|null} [options.requireTyped] Nama objek yang harus diketik ulang sebelum lolos.
 * @returns {Promise<boolean>} true bila pengguna menyetujui.
 */
export function confirmAction({
    title,
    text,
    confirmText,
    danger = false,
    requireTyped = null,
} = {}) {
    const options = {
        title,
        text,
        icon: danger ? 'warning' : 'question',
        confirmButtonText: confirmText ?? t('ui.actions.confirm'),
        cancelButtonText: t('ui.actions.cancel'),
        focusCancel: danger,
        customClass: {
            ...baseOptions().customClass,
            confirmButton: danger ? 'btn btn--danger' : 'btn btn--primary',
            cancelButton: 'btn btn--secondary',
        },
    };

    if (requireTyped !== null) {
        options.input = 'text';
        options.inputPlaceholder = requireTyped;
        options.inputValidator = (value) =>
            value === requireTyped ? undefined : t('ui.dialog.mismatch');
        options.text = `${text ?? ''} ${t('ui.dialog.type_to_confirm', { name: requireTyped })}`.trim();
    }

    return openDialog(options).then((result) => Boolean(result.isConfirmed));
}

/**
 * Prompt teks singkat.
 *
 * @returns {Promise<string|null>} Teks yang diketik, atau null bila dibatalkan.
 */
export function promptText({
    title,
    text,
    inputValue = '',
    inputPlaceholder = '',
    confirmText,
    inputValidator,
} = {}) {
    const options = {
        title,
        text,
        input: 'text',
        inputValue,
        inputPlaceholder,
        confirmButtonText: confirmText ?? t('ui.actions.save'),
        cancelButtonText: t('ui.actions.cancel'),
        focusCancel: true,
        customClass: {
            ...baseOptions().customClass,
            confirmButton: 'btn btn--primary',
            cancelButton: 'btn btn--secondary',
        },
    };

    if (inputValidator) {
        options.inputValidator = inputValidator;
    }

    return openDialog(options).then((result) =>
        result.isConfirmed ? String(result.value ?? '') : null
    );
}

/**
 * Toast sukses/ info (tertutup otomatis) atau error (bertahan sampai ditutup).
 */
export function toast({ type = 'success', title, text, confirmText, persistent = false, onConfirm } = {}) {
    return new Promise((resolve) => {
        enqueueToast({
            type,
            title,
            text,
            confirmText,
            persistent,
            onConfirm: () => {
                if (onConfirm) {
                    onConfirm();
                }
                resolve(true);
            },
            onOpen: () => {
                if (!onConfirm) {
                    resolve(true);
                }
            },
        });
    });
}

/**
 * Dialog kesalahan sistem (500, jaringan, 403) dengan tombol ulangi opsional.
 */
export function errorDialog({ title, text, retryText, onRetry } = {}) {
    const options = {
        title: title ?? t('ui.errors.page_title'),
        text: text ?? t('ui.toast.error'),
        icon: 'error',
        confirmButtonText: retryText ?? t('ui.actions.close'),
        allowOutsideClick: false,
        customClass: {
            ...baseOptions().customClass,
            confirmButton: onRetry ? 'btn btn--primary' : 'btn btn--secondary',
        },
    };

    if (onRetry) {
        options.showCancelButton = true;
        options.cancelButtonText = t('ui.actions.close');
        options.customClass.cancelButton = 'btn btn--secondary';
    }

    return openDialog(options).then((result) => {
        if (result.isConfirmed && onRetry) {
            onRetry();
        }
    });
}

/** Dialog tanpa aksi (pesan tunggal). */
export function infoDialog({ title, text } = {}) {
    return openDialog({
        title,
        text,
        icon: 'info',
        confirmButtonText: t('ui.actions.close'),
        customClass: {
            ...baseOptions().customClass,
            confirmButton: 'btn btn--primary',
        },
    });
}

/**
 * Form destruktif wajib membawa persetujuan (RequireConfirmation).
 * JS mengubah _confirmed menjadi 1 hanya setelah pengguna menyetujui.
 */
function bindConfirmForms(root = document) {
    root.querySelectorAll('form[data-confirm]').forEach((form) => {
        if (form.dataset.confirmBound === '1') {
            return;
        }
        form.dataset.confirmBound = '1';

        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') {
                return;
            }

            event.preventDefault();

            confirmAction({
                title:
                    form.dataset.confirmTitle ??
                    t('ui.dialog.confirm_title'),
                text: form.dataset.confirmText ?? t('ui.dialog.destructive_text'),
                confirmText: form.dataset.confirmLabel || undefined,
                danger: form.dataset.confirmDanger === '1',
                requireTyped: form.dataset.confirmTyped ?? null,
            }).then((approved) => {
                if (!approved) {
                    return;
                }

                form.dataset.confirmed = '1';

                let field = form.querySelector('input[name="_confirmed"]');
                if (!field) {
                    field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = '_confirmed';
                    form.appendChild(field);
                }
                field.value = '1';

                form.submit();
            });
        });
    });
}

/**
 * Form panjang (mis. panggilan LLM) → tombol jadi nonaktif dan teks
 * berganti status memuat, supaya tidak diklik dua kali (Section 11.6).
 */
function bindPendingForms(root = document) {
    root.querySelectorAll('form[data-pending-form]').forEach((form) => {
        if (form.dataset.pendingBound === '1') {
            return;
        }
        form.dataset.pendingBound = '1';

        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]');

            if (!button || button.disabled) {
                return;
            }

            const label = button.dataset.pendingLabel ?? t('ui.states.loading');

            button.dataset.originalLabel = button.textContent;
            button.textContent = label;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');

            // Kembalikan tombol bila server merespons dengan halaman yang sama
            // lewat bfcache (tombol kembali aktif).
            window.addEventListener('pageshow', () => {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                button.textContent = button.dataset.originalLabel ?? button.textContent;
            }, { once: true });
        });
    });
}

/**
 * Flash server menjadi toast (Section 11.6.A). Payload JSON dikirim satu kali
 * oleh `<x-panel.flash>`; tidak ada string tampilan di sini.
 */
function bindServerFlashes(root = document) {
    root.querySelectorAll('[data-flash-payload]').forEach((node) => {
        if (node.dataset.flashBound === '1') {
            return;
        }
        node.dataset.flashBound = '1';

        let payload = [];

        try {
            payload = JSON.parse(node.dataset.flashPayload ?? '[]');
        } catch {
            payload = [];
        }

        if (!Array.isArray(payload)) {
            return;
        }

        payload.forEach((flash) => {
            toast({
                type: flash.type ?? 'success',
                title: flash.title ?? undefined,
                text: flash.text ?? undefined,
                confirmText: flash.confirmText ?? undefined,
                persistent: flash.persistent === true,
            });
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        bindConfirmForms();
        bindPendingForms();
        bindServerFlashes();
    });
} else {
    bindConfirmForms();
    bindPendingForms();
    bindServerFlashes();
}

window.dialog = { confirmAction, promptText, toast, errorDialog, infoDialog };
