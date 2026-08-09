import Mask from '@alpinejs/mask';
import Sort from '@alpinejs/sort';
import { createEcho } from './echo';

/**
 * Tempo real no painel (PRD §3.6, Fase 4): inicializa `window.Echo` antes do
 * Livewire para que o listener `#[On('echo:vitrine,...')]` da tela de
 * Disponibilidade funcione — é assim que operadores com o painel aberto
 * simultaneamente veem a mudança feita por outro operador, sem recarregar a
 * página.
 *
 * Importante: `window.Echo` só é atribuído quando há credenciais Pusher
 * configuradas. O suporte nativo do Livewire a `echo:` só verifica
 * `typeof window.Echo === "undefined"` — atribuir `null` (em vez de deixar
 * indefinido) faz o Livewire tentar chamar `window.Echo.channel(...)` e
 * lançar uma exceção durante a hidratação do componente, impedindo-o de
 * ser registrado (o toggle de disponibilidade parava de responder). Sem
 * credenciais, `window.Echo` permanece indefinido e o Livewire apenas
 * registra um aviso no console (a sincronização entre operadores fica
 * indisponível, mas o restante do painel funciona normalmente).
 */
const echo = createEcho();
if (echo) {
    window.Echo = echo;
}

/**
 * Aviso de conexão (PRD §5.4, Fase 4, item 6): o Operador precisa perceber
 * imediatamente quando o dispositivo perde conexão, já que uma alteração de
 * disponibilidade feita offline não é persistida nem propagada.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.store('connectivity', {
        online: navigator.onLine,
    });

    window.addEventListener('online', () => {
        window.Alpine.store('connectivity').online = true;
    });

    window.addEventListener('offline', () => {
        window.Alpine.store('connectivity').online = false;
    });
});

/**
 * Livewire 3 já inclui e inicializa o Alpine.js internamente. O evento
 * `alpine:init` é disparado antes de `Alpine.start()`, permitindo registrar
 * plugins e helpers globais aqui sem precisar importar/instanciar o Alpine
 * manualmente.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.plugin(Mask);
    window.Alpine.plugin(Sort);

    /**
     * Máscara monetária brasileira usada nos campos de preço (PRD §5.5,
     * §9.4): o usuário digita apenas números e o campo formata como
     * "R$ 12,50" em tempo real, tratando os dois últimos dígitos como
     * centavos (ex.: digita "1250" -> exibe "R$ 12,50").
     *
     * Uso: <input x-mask:dynamic="moneyMask($input)" wire:model="price">
     */
    window.moneyMask = function (input) {
        let negative = input.startsWith('-');
        input = input.replace(/\D/g, '');

        if (input === '') {
            return 'R$ 0,00';
        }

        input = (Number(input) / 100).toFixed(2);
        input = input.toString().replace('.', ',');
        input = input.replace(/\B(?=(\d{3})+(?!\d)(?=,))/g, '.');

        return (negative ? '-' : '') + 'R$ ' + input;
    };
});
