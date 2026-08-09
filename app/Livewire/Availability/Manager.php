<?php

namespace App\Livewire\Availability;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductAvailabilityService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * Tela de Disponibilidade (PRD §5.4, Fase 4): página inicial do
 * Operador, também acessível ao Administrador. Interface única
 * adaptada por perfil (PRD §5.3) — nenhuma ação aqui altera preço,
 * cadastro, categorias ou usuários.
 *
 * Regra inegociável: esta classe nunca escreve `is_available`
 * diretamente no model — toda alteração passa por
 * `ProductAvailabilityService`.
 */
#[Layout('layouts.panel')]
#[Title('Disponibilidade')]
class Manager extends Component
{
    public string $search = '';

    public ?int $errorProductId = null;

    public ?string $errorMessage = null;

    /**
     * Um toque → chama o serviço → salva imediatamente, sem tela de
     * confirmação (PRD §5.4, requisito crítico).
     */
    public function toggle(int $productId): void
    {
        $this->errorProductId = null;
        $this->errorMessage = null;

        $product = Product::findOrFail($productId);

        try {
            app(ProductAvailabilityService::class)->toggle($product, Auth::user());
        } catch (Throwable $e) {
            report($e);

            $this->errorProductId = $productId;
            $this->errorMessage = "Não foi possível atualizar \"{$product->name}\". Verifique sua conexão e tente novamente.";
        }
    }

    /**
     * Sincronização entre operadores (PRD Fase 4, item 7): quando
     * qualquer usuário altera a disponibilidade de um produto, todos os
     * painéis de Disponibilidade abertos (Livewire ouvindo o canal
     * público via Laravel Echo) atualizam a lista automaticamente.
     */
    #[On('echo:vitrine,.product.availability.changed')]
    public function refresh(): void
    {
        // Corpo vazio de propósito: o Livewire já re-renderiza o
        // componente ao processar este listener, e `render()` sempre
        // consulta o estado atual do banco.
    }

    public function render()
    {
        $productsByCategory = Product::query()
            ->where('is_active', true)
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('position')
            ->get()
            ->groupBy('category_id');

        return view('livewire.availability.manager', [
            'productsByCategory' => $productsByCategory,
            'categories' => Category::orderBy('position')->get(),
        ]);
    }
}
