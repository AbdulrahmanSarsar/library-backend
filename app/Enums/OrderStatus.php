<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Preparing = 'preparing';
    case Sent = 'sent';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __("statuses.order.{$this->value}");
    }

    public function allowedTransitionsFor(UserRole $role): array
    {
        return match ([$this, $role]) {
            [self::Preparing, UserRole::Admin] => [self::Sent, self::Cancelled],
            [self::Sent, UserRole::Admin] => [self::Received],
            [self::Sent, UserRole::Customer] => [self::Received],
            [self::Preparing, UserRole::Customer] => [self::Cancelled],
            default => [],
        };
    }

    public function canTransitionTo(self $to, UserRole $role): bool
    {
        return in_array($to, $this->allowedTransitionsFor($role), true);
    }
}
