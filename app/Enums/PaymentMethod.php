<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case Card = 'card';
    case EWallet = 'e_wallet';

    public function requiresReference(): bool
    {
        return in_array($this, [self::Card, self::EWallet], true);
    }
}
?>