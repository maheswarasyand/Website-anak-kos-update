/**
 * Tombol "Tampilkan / Sembunyikan" pada kolom kata sandi.
 * Memakai delegasi klik, jadi tetap bekerja setelah wire:navigate dan pembaruan Livewire.
 */
document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-password-toggle]') : null;

    if (!button) {
        return;
    }

    const input = document.getElementById(button.getAttribute('aria-controls') || '');

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    const reveal = input.type === 'password';

    input.type = reveal ? 'text' : 'password';
    button.textContent = reveal ? 'Sembunyikan' : 'Tampilkan';
    button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
    button.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});

// Jangan biarkan kata sandi tetap terlihat saat halaman dimuat ulang dari cache browser.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls') || '');

        if (input instanceof HTMLInputElement && input.type !== 'password') {
            input.type = 'password';
            button.textContent = 'Tampilkan';
            button.setAttribute('aria-pressed', 'false');
        }
    });
});
