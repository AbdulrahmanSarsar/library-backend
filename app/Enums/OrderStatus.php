<?php
namespace App\Enums;

enum OrderStatus: string
{
    case Preparing = 'preparing';
    case Sent = 'sent';
    case Received = 'received';

    public function label(): string
    {
        return __("statuses.order.{$this->value}");
    }

    public function allowedTransitionsFor(UserRole $role): array
    {
        return match ([$this, $role]) {
            [self::Preparing, UserRole::Admin]    => [self::Sent],
            [self::Sent,      UserRole::Admin]    => [self::Received],
            [self::Sent,      UserRole::Customer] => [self::Received],
            default => [],
        };
    }

    public function canTransitionTo(self $to, UserRole $role): bool
    {
        return in_array($to, $this->allowedTransitionsFor($role), true);
    }
} 
?>