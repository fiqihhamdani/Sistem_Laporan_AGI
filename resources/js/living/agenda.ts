import { createApp } from 'vue';
import Agenda from './Agenda.vue';

export function attachAgenda(root: HTMLElement) {
    const config = root.querySelector<HTMLScriptElement>('script[type="application/json"]');
    const host = root.querySelector<HTMLElement>('[data-calendar]');
    if (!config?.textContent || !host) return;

    createApp(Agenda, { agenda: JSON.parse(config.textContent) }).mount(host);
    root.querySelector('[data-agenda-fallback]')?.setAttribute('hidden', '');
}
