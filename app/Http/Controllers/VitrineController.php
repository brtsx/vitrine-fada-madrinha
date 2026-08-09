<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\VitrineSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Throwable;

/**
 * Vitrine pública (PRD §4). Página somente leitura, sem autenticação e
 * sem Livewire (Fase 3, item 7 — "HTML/CSS/JS mínimos").
 */
class VitrineController extends Controller
{
    public function show(): View
    {
        try {
            $settings = VitrineSetting::current();

            $categories = Category::query()
                ->where('is_visible', true)
                ->orderBy('position')
                ->with(['products' => function ($query) {
                    $query->where('is_active', true)->orderBy('position');
                }])
                ->get()
                ->filter(fn (Category $category) => $category->products->isNotEmpty())
                ->values();
        } catch (Throwable $e) {
            report($e);

            return view('vitrine.error');
        }

        return view('vitrine.show', [
            'settings' => $settings,
            'categories' => $categories,
        ]);
    }

    /**
     * Fallback de polling (PRD §4.8, §3.6, Fase 4): consultado pelo
     * front-end da vitrine a cada 30s quando o Pusher está indisponível.
     * Retorna exatamente o mesmo conjunto de produtos exibidos em
     * `show()` — nunca infere estado, sempre lê o valor real do banco.
     */
    public function status(): JsonResponse
    {
        $products = Product::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_visible', true))
            ->get(['id', 'is_available']);

        return response()->json(['products' => $products]);
    }
}
