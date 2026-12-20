<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id && $order->is_demo;
    }

    public function editItem(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    public function changeStatus(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    public function annotate(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }
}
