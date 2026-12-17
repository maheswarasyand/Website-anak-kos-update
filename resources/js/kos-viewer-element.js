import { mountSoftwareKos } from './kos-software.js';
/** WebGL renderer first; independent, interactive Canvas 2D projection as fallback. */
class KosViewer extends HTMLElement {
    connectedCallback() { this.retry(); }
    async retry() {
        const token = (this.token = (this.token || 0) + 1);
        this.viewer?.dispose(); this.viewer = null; this.replaceChildren();
        this.dataset.mode = 'loading'; this.dataset.renderer = ''; this.dataset.roomId = ''; this.dataset.hoverId = '';
        let rooms;
        try { rooms = JSON.parse(this.dataset.rooms || '[]'); if (!rooms.length) throw new Error('Tidak ada kamar'); }
        catch(error) { this.fail(error); return; }
        const valid = () => this.isConnected && token === this.token;
        const fallback = () => {
            if (!valid()) return;
            this.viewer?.dispose(); this.viewer = null; this.replaceChildren();
            try { this.viewer = mountSoftwareKos(this, rooms); } catch(error) { this.fail(error); }
        };
        if (this.hasAttribute('data-lite')) { fallback(); return; }
        try {
            const { mountKosViewer } = await import('./kos3d.js');
            if (!valid()) return;
            this.dataset.renderer = 'webgl';
            this.viewer = mountKosViewer(this, rooms);
            if (this.dataset.mode === 'error') { fallback(); return; }
            const currentViewer = this.viewer;
            this.querySelector('canvas')?.addEventListener('webglcontextlost', () => queueMicrotask(() => {
                if (this.viewer === currentViewer) fallback();
            }), { once: true });
        } catch(error) { console.warn('SmartKos: memakai model 3D ringan', error); fallback(); }
    }
    fail(error) { console.error('SmartKos: penampil 3D gagal', error); this.dataset.mode = 'error'; window.dispatchEvent(new CustomEvent('kos-state', {detail:{mode:'error'}})); }
    disconnectedCallback() { this.token = (this.token || 0) + 1; this.viewer?.dispose(); this.viewer = null; }
}
if (!customElements.get('kos-viewer')) customElements.define('kos-viewer', KosViewer);
