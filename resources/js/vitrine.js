import { createEcho } from './echo';

/**
 * Vitrine pública (PRD §4.6): navegação estilo iFood.
 *
 * O toque em uma aba e o scroll suave até a seção correspondente são
 * feitos apenas com HTML/CSS nativos (link de âncora + `scroll-smooth` +
 * `scroll-mt-*`), sem JavaScript. Este bloco cuida apenas do destaque
 * visual da aba ativa conforme o scroll (scroll-spy), mantendo o JS da
 * vitrine mínimo (Fase 3, item 7 — sem Alpine/Livewire nesta página).
 */
const sections = document.querySelectorAll('[data-category-section]');
const tabs = document.querySelectorAll('[data-category-tab]');

if (sections.length > 0 && tabs.length > 0) {
    const ACTIVE_CLASS = 'category-tab-active';
    const INACTIVE_CLASS = 'category-tab-idle';

    const prefersReducedMotion = () =>
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const setActiveCategory = (categoryId, { scrollTab = true } = {}) => {
        tabs.forEach((tab) => {
            const isActive = tab.dataset.categoryTab === categoryId;

            tab.classList.toggle(ACTIVE_CLASS, isActive);
            tab.classList.toggle(INACTIVE_CLASS, !isActive);

            if (isActive) {
                tab.setAttribute('aria-current', 'true');
            } else {
                tab.removeAttribute('aria-current');
            }

            if (isActive && scrollTab) {
                tab.scrollIntoView({
                    block: 'nearest',
                    inline: 'center',
                    behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                });
            }
        });
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    setActiveCategory(entry.target.dataset.categorySection);
                }
            });
        },
        { rootMargin: '-45% 0px -50% 0px', threshold: 0 },
    );

    sections.forEach((section) => observer.observe(section));

    // Destaque inicial da primeira categoria (sem scroll horizontal no load).
    setActiveCategory(sections[0].dataset.categorySection, { scrollTab: false });
}

/**
 * Atualização de disponibilidade em tempo real (PRD §3.6, §4.4, §4.8,
 * Fase 4): aplicada apenas quando o card do produto correspondente
 * existe na página (produto ativo, categoria visível) — nunca insere ou
 * remove produtos da vitrine, apenas alterna a aparência de "Esgotado".
 *
 * Implementado em JavaScript puro (sem Alpine.js), na mesma linha da
 * decisão já tomada na Fase 3 de manter o JS da vitrine mínimo — o
 * resultado visual é idêntico ao descrito no plano original.
 */
function applyAvailability(productId, isAvailable) {
    const card = document.querySelector(`[data-product-card="${productId}"]`);

    if (!card) {
        return;
    }

    const photo = card.querySelector('[data-product-photo]');
    const badge = card.querySelector('[data-product-badge]');

    photo?.classList.toggle('grayscale', !isAvailable);
    photo?.classList.toggle('opacity-60', !isAvailable);
    badge?.classList.toggle('hidden', isAvailable);
}

const POLL_INTERVAL_MS = 30000;
let pollTimer = null;

/**
 * Busca o estado real de disponibilidade no backend e aplica a todos os
 * cards — nunca infere estado localmente (PRD §3.6: "nunca altera
 * estado visual de forma otimista/local sem confirmação do backend").
 */
async function pollAvailability() {
    try {
        const response = await fetch('/status', { headers: { Accept: 'application/json' } });

        if (!response.ok) {
            return;
        }

        const { products } = await response.json();
        products.forEach((product) => applyAvailability(String(product.id), product.is_available));
    } catch {
        // Falha de rede: mantém o estado atual e tenta novamente no
        // próximo ciclo de 30s.
    }
}

function startPolling() {
    if (pollTimer) {
        return;
    }

    pollAvailability();
    pollTimer = window.setInterval(pollAvailability, POLL_INTERVAL_MS);
}

function stopPolling() {
    if (!pollTimer) {
        return;
    }

    window.clearInterval(pollTimer);
    pollTimer = null;
}

if (document.querySelector('[data-product-card]')) {
    const echo = createEcho();

    if (echo) {
        echo.channel('vitrine').listen('.product.availability.changed', (event) => {
            applyAvailability(String(event.product_id), event.is_available);
        });

        // Fallback de polling enquanto o Pusher está indisponível
        // (PRD §4.8): a própria biblioteca já tenta reconectar
        // automaticamente; ao reconectar, o polling é interrompido.
        echo.connector.pusher.connection.bind('state_change', ({ current }) => {
            if (current === 'connected') {
                stopPolling();
            } else if (current === 'unavailable' || current === 'failed') {
                startPolling();
            }
        });
    } else {
        // Sem credenciais Pusher configuradas: a vitrine opera
        // integralmente via polling.
        startPolling();
    }
}
