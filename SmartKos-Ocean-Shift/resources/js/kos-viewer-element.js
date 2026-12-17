/**
 * <kos-viewer data-rooms="[...]"> memuat three.js hanya saat halaman Kamar 3D dibuka,
 * lalu membersihkannya ketika elemen dilepas (aman untuk wire:navigate).
 */
class KosViewer extends HTMLElement {
    connectedCallback() {
        const token = (this.token = (this.token || 0) + 1);

        import('./kos3d.js')
            .then(({ mountKosViewer }) => {
                if (!this.isConnected || token !== this.token) {
                    return;
                }

                this.viewer = mountKosViewer(this, JSON.parse(this.dataset.rooms || '[]'));
            })
            .catch(() => {
                this.dataset.mode = 'error';
                window.dispatchEvent(new CustomEvent('kos-state', { detail: { mode: 'error' } }));
            });
    }

    disconnectedCallback() {
        this.token = (this.token || 0) + 1;
        this.viewer?.dispose();
        this.viewer = null;
    }
}

if (!customElements.get('kos-viewer')) {
    customElements.define('kos-viewer', KosViewer);
}
