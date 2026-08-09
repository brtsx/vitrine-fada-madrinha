{{--
    Card de produto na vitrine pública (PRD §4.3, §4.4). Produto esgotado
    permanece visível — foto acinzentada e selo "Esgotado", preço normal.

    Os atributos `data-product-*` permitem que `resources/js/vitrine.js`
    atualize este card em tempo real (Fase 4). O selo "Esgotado" fica
    sempre no DOM (visibilidade controlada por `hidden`).
--}}
<div class="flex items-center gap-4 rounded-2xl border border-brand-line bg-white p-3.5 shadow-soft transition duration-180" data-product-card="{{ $product->id }}">
    <div class="relative h-28 w-28 sm:h-32 sm:w-32 flex-shrink-0 overflow-hidden rounded-xl bg-brand-soft">
        @if ($product->photo_path)
            <img
                src="{{ Illuminate\Support\Facades\Storage::url($product->photo_path) }}"
                alt="{{ $product->name }}"
                width="128"
                height="128"
                loading="lazy"
                decoding="async"
                data-product-photo
                class="h-full w-full object-cover transition duration-180 {{ $product->is_available ? '' : 'grayscale opacity-60' }}"
            >
        @else
            <div class="flex h-full w-full items-center justify-center" aria-hidden="true">
                <img src="{{ asset('brand/simbolo-bordo.png') }}" alt="" class="h-10 w-10 object-contain opacity-40">
            </div>
        @endif

        <span data-product-badge class="absolute inset-0 flex items-center justify-center {{ $product->is_available ? 'hidden' : '' }}">
            <span class="rounded-full bg-brand-ink px-3 py-1 text-xs font-semibold tracking-wide text-white shadow-soft ring-1 ring-white/40">
                Esgotado
            </span>
        </span>
    </div>

    <div class="min-w-0 flex-1 py-0.5">
        <p class="text-sm sm:text-base font-semibold text-[#1C1214] leading-snug">{{ $product->name }}</p>
        @if (filled($product->description))
            <p class="mt-1 text-xs sm:text-sm text-[#4A3A3E] leading-relaxed">{{ $product->description }}</p>
        @endif
        <p class="mt-1.5 text-lg sm:text-xl font-bold text-brand-red tracking-tight">
            {{ \App\Services\BrlPriceFormatter::format((string) $product->price) }}
        </p>
    </div>
</div>
