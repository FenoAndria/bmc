<?php

namespace App\Enums;

enum TipStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Expired = 'expired';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /**
     * A tip only moves forward: pending → paid → refunded,
     * or pending → expired / failed.
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Paid, self::Expired, self::Failed], true),
            self::Paid => $next === self::Refunded,
            self::Expired, self::Failed, self::Refunded => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Paid => 'Payé',
            self::Expired => 'Expiré',
            self::Failed => 'Échoué',
            self::Refunded => 'Remboursé',
        };
    }
}
