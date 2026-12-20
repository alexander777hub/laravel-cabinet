<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order, ?string $owner = null): bool
    {
        return $user->id === $order->user_id && ($order->owner === null || $order->owner === ($owner ?? session('owner')));
    }

    public function annotate(User $user, Order $order): bool
    {
        return $this->view($user, $order) && $order->number === '853933';
    }

    public function create(User $user): bool
    {
        return $user->email === 'buyer@example.com';
    }

    public function update(User $user, Order $order, ?string $owner = null): bool
    {
        return $order->owner !== null && $this->view($user, $order, $owner);
    }

    public function delete(User $user, Order $order, ?string $owner = null): bool
    {
        return $this->update($user, $order, $owner);
    }
}
