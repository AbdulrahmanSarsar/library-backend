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

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return match ($this) {
            self::CashOnDelivery => $locale === 'ar' ? 'الدفع عند الاستلام' : 'Cash on Delivery',
            self::Card           => $locale === 'ar' ? 'بطاقة' : 'Card',
            self::EWallet        => $locale === 'ar' ? 'محفظة إلكترونية' : 'E-Wallet',
        };
    }
}