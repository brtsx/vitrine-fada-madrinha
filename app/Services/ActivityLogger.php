<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Ponto único de gravação do log de auditoria (PRD §9.1).
 *
 * Todas as ações relevantes (produtos, categorias, usuários, configurações
 * da vitrine) devem ser registradas através deste serviço, nunca gravando
 * diretamente em ActivityLog a partir de componentes ou controllers.
 */
class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function log(ActivityAction $action, Model $entity, ?User $actor, array $payload = []): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entity::class,
            'entity_id' => $entity->getKey(),
            'payload' => $payload,
        ]);
    }
}
