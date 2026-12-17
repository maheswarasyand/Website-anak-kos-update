import './kos-viewer-element.js';
import './password-toggle.js';

let avatarPreviewUrl = null;

const avatarTypes = ['image/jpeg', 'image/png', 'image/webp'];

function showAvatarStatus(status, message, isError = false) {
    status.textContent = message;
    status.classList.toggle('text-rose-600', isError);
    status.classList.toggle('text-indigo-600', !isError);
    status.hidden = false;
}

function resetAvatarPreview(input) {
    const preview = document.querySelector('[data-avatar-preview]');
    const placeholder = document.querySelector('[data-avatar-placeholder]');
    const resetButton = document.querySelector('[data-avatar-reset]');
    const status = document.querySelector('[data-avatar-status]');

    if (!preview || !placeholder || !resetButton || !status) {
        return;
    }

    if (avatarPreviewUrl) {
        URL.revokeObjectURL(avatarPreviewUrl);
        avatarPreviewUrl = null;
    }

    input.value = '';
    preview.src = preview.dataset.avatarOriginal || '';
    preview.hidden = !preview.dataset.avatarOriginal;
    preview.alt = `Pratinjau avatar ${document.querySelector('[name="name"]')?.value || ''}`;
    placeholder.hidden = Boolean(preview.dataset.avatarOriginal);
    resetButton.hidden = true;
    status.hidden = true;
    status.textContent = '';
}

document.addEventListener('change', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || !input.matches('[data-avatar-input]')) {
        return;
    }

    const file = input.files?.[0];
    const preview = document.querySelector('[data-avatar-preview]');
    const placeholder = document.querySelector('[data-avatar-placeholder]');
    const resetButton = document.querySelector('[data-avatar-reset]');
    const status = document.querySelector('[data-avatar-status]');

    if (!preview || !placeholder || !resetButton || !status) {
        return;
    }

    if (avatarPreviewUrl) {
        URL.revokeObjectURL(avatarPreviewUrl);
        avatarPreviewUrl = null;
    }

    if (!file) {
        resetAvatarPreview(input);
        return;
    }

    if (!avatarTypes.includes(file.type)) {
        resetAvatarPreview(input);
        showAvatarStatus(status, 'Pilih foto berformat JPG, PNG, atau WebP.', true);
        return;
    }

    avatarPreviewUrl = URL.createObjectURL(file);
    preview.src = avatarPreviewUrl;
    preview.alt = `Pratinjau avatar ${file.name}`;
    preview.hidden = false;
    placeholder.hidden = true;
    resetButton.hidden = false;
    showAvatarStatus(status, `Pratinjau foto baru: ${file.name}. Foto diterapkan setelah kamu menyimpan perubahan.`);
});

document.addEventListener('click', (event) => {
    const resetButton = event.target instanceof Element
        ? event.target.closest('[data-avatar-reset]')
        : null;

    if (!resetButton) {
        return;
    }

    const input = document.querySelector('[data-avatar-input]');

    if (input instanceof HTMLInputElement) {
        resetAvatarPreview(input);
    }
});

document.addEventListener('livewire:navigating', () => {
    if (avatarPreviewUrl) {
        URL.revokeObjectURL(avatarPreviewUrl);
        avatarPreviewUrl = null;
    }
});

document.addEventListener('error', (event) => {
    const preview = event.target;

    if (!(preview instanceof HTMLImageElement) || !preview.matches('[data-avatar-preview]') || !avatarPreviewUrl) {
        return;
    }

    const input = document.querySelector('[data-avatar-input]');
    const status = document.querySelector('[data-avatar-status]');

    if (!(input instanceof HTMLInputElement) || !status) {
        return;
    }

    resetAvatarPreview(input);
    showAvatarStatus(status, 'Foto ini tidak dapat ditampilkan. Silakan pilih file gambar lain.', true);
}, true);

// PWA: daftarkan service worker hanya di produksi.
if ('serviceWorker' in navigator && import.meta.env.PROD && !['localhost', '127.0.0.1', '[::1]'].includes(location.hostname)) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// Never show a broken image glyph over initials. Works after Livewire navigation.
function repairAvatars(root = document) {
    root.querySelectorAll('img[data-avatar-fallback]').forEach(img => { if (img.complete && img.naturalWidth === 0) img.hidden = true; });
}
document.addEventListener('error', e => {
    if (e.target instanceof HTMLImageElement && e.target.matches('[data-avatar-fallback]')) e.target.hidden = true;
}, true);
document.addEventListener('livewire:navigated', () => repairAvatars());
repairAvatars();
