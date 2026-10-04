import { Modal } from 'bootstrap';

const activeModals = new WeakSet();
document.addEventListener('show.bs.modal', event => activeModals.add(event.target));
document.addEventListener('hidden.bs.modal', event => activeModals.delete(event.target));

export function showModal(selector) {
    const element = document.querySelector(selector);
    if (element) Modal.getOrCreateInstance(element, { backdrop: 'static', keyboard: false }).show();
}
export function hideModal(selector) {
    const element = document.querySelector(selector);
    if (element) Modal.getInstance(element)?.hide();
}

export function disposeModals(selectors) {
    selectors.map(selector => document.querySelector(selector)).filter(Boolean).forEach(element => {
        const instance = Modal.getInstance(element);
        if (!instance) return;
        if (activeModals.has(element) || element.classList.contains('show')) {
            element.addEventListener('hidden.bs.modal', () => instance.dispose(), { once: true });
            // Route changes can arrive during the opening transition. Bootstrap
            // ignores hide() until shown.bs.modal, so request it again then.
            element.addEventListener('shown.bs.modal', () => instance.hide(), { once: true });
            instance.hide();
        } else instance.dispose();
    });
}
