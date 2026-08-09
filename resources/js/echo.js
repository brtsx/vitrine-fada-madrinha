import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Tempo real via Pusher (PRD §3.6, Fase 4). Compartilhado pelo painel
 * (`app.js`) e pela vitrine pública (`vitrine.js`).
 *
 * Retorna `null` quando não há credenciais configuradas (`VITE_PUSHER_APP_KEY`
 * vazio) — situação normal em desenvolvimento local sem conta Pusher. Nesse
 * caso, quem consome esta função deve tratar a ausência de tempo real (ex.:
 * a vitrine cai direto no fallback de polling, ver `vitrine.js`).
 */
export function createEcho() {
    const key = import.meta.env.VITE_PUSHER_APP_KEY;

    if (!key) {
        return null;
    }

    window.Pusher = Pusher;

    return new Echo({
        broadcaster: 'pusher',
        key,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
        forceTLS: true,
    });
}
