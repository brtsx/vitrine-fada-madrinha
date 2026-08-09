<?php

namespace App\Enums;

/**
 * Ações registradas no log de auditoria (PRD §9.1).
 *
 * Cobre todas as fases do MVP; cada fase utiliza apenas o subconjunto
 * relevante ao que está sendo implementado.
 */
enum ActivityAction: string
{
    case ProductCreated = 'product.created';
    case ProductUpdated = 'product.updated';
    case ProductDeleted = 'product.deleted';
    case ProductPriceChanged = 'product.price_changed';
    case ProductActivated = 'product.activated';
    case ProductDeactivated = 'product.deactivated';
    case ProductAvailabilityChanged = 'product.availability_changed';

    case CategoryCreated = 'category.created';
    case CategoryUpdated = 'category.updated';
    case CategoryDeleted = 'category.deleted';
    case CategoryHidden = 'category.hidden';
    case CategoryShown = 'category.shown';

    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case UserDeactivated = 'user.deactivated';
    case UserReactivated = 'user.reactivated';
    case UserDeleted = 'user.deleted';
    case UserPasswordReset = 'user.password_reset';
    case UserSessionsRevoked = 'user.sessions_revoked';

    case VitrineSettingsUpdated = 'vitrine_settings.updated';
}
