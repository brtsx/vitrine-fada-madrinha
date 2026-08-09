<?php

namespace App\Events;

use App\Models\Product;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Disparado exclusivamente por `App\Services\ProductAvailabilityService`
 * quando a disponibilidade de um produto muda (PRD §3.6, §4.4, Fase 4).
 *
 * Canal público único (`vitrine`), sem necessidade de autorização — a
 * informação de disponibilidade já é pública na vitrine.
 *
 * Implementa `ShouldBroadcastNow` (em vez de `ShouldBroadcast`) para não
 * depender de um worker de fila em execução: a hospedagem compartilhada
 * prevista no PRD (§3, Hostinger) não garante um worker persistente, e o
 * requisito "poucos segundos, sem confirmação" (PRD §5.4) exige entrega
 * determinística no mesmo request que persiste a mudança.
 */
class ProductAvailabilityChanged implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public Product $product) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('vitrine')];
    }

    public function broadcastAs(): string
    {
        return 'product.availability.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'product_id' => $this->product->id,
            'is_available' => $this->product->is_available,
        ];
    }
}
