/**
 * Entry JS auth (Section 11.7). Tanpa framework dan tanpa SweetAlert2:
 * halaman auth harus tetap ringan dan berfungsi penuh tanpa JS.
 *
 * Satu perilaku: cegah kiriman ganda saat pengguna menekan tombol dua kali.
 * Server tetap memvalidasi semuanya.
 */

document.querySelectorAll('form[data-once]').forEach((form) => {
    form.addEventListener('submit', () => {
        const submitter = form.querySelector('[type="submit"]');

        if (!submitter || submitter.dataset.submitting === 'true') {
            return;
        }

        submitter.dataset.submitting = 'true';
        submitter.setAttribute('aria-busy', 'true');
    });
});

// Fokus kembali ke field pertama yang salah supaya keyboard langsung di posisi benar.
const invalid = document.querySelector('[aria-invalid="true"]');

if (invalid && !invalid.contains(document.activeElement)) {
    invalid.focus({ preventScroll: true });
}
