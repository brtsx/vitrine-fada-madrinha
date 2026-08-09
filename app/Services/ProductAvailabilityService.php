<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Events\ProductAvailabilityChanged;
use App\Models\Product;
use App\Models\User;

/**
 * Único ponto responsável por alterar a disponibilidade de um produto
 * (PRD §5.4, §9.1, Fase 4).
 *
 * Regra arquitetural inegociável (Plano de Implementação, Fase 4):
 * componentes Livewire nunca escrevem `is_available` diretamente no
 * model — sempre chamam este serviço, que garante a ordem persistência
 * → log de auditoria → broadcast. Se a persistência falhar, uma
 * exceção é lançada e nem o log nem o evento são disparados — nunca há
 * atualização "fantasma" no frontend sem confirmação real do backend.
 */
class ProductAvailabilityService
{
    public function __construct(private ActivityLogger $activityLogger) {}

    /**
     * Define explicitamente o estado de disponibilidade. Idempotente:
     * se o produto já está no estado solicitado, nada é persistido,
     * logado ou disparado.
     */
    public function setAvailability(Product $product, bool $isAvailable, User $actor): Product
    {
        if ($product->is_available === $isAvailable) {
            return $product;
        }

        $product->is_available = $isAvailable;
        $product->save();

        $this->activityLogger->log(ActivityAction::ProductAvailabilityChanged, $product, $actor, [
            'name' => $product->name,
            'is_available' => $isAvailable,
        ]);

        ProductAvailabilityChanged::dispatch($product);

        return $product;
    }

    /**
     * Alterna o estado atual — usado pelo botão de toque único da tela
     * de Disponibilidade (PRD §5.4).
     */
    public function toggle(Product $product, User $actor): Product
    {
        return $this->setAvailability($product, ! $product->is_available, $actor);
    }
}
