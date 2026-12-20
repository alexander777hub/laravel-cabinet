<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(base_path('order.json')), true, flags: JSON_THROW_ON_ERROR);
        $user = User::firstOrCreate(['email' => 'buyer@example.com'], ['name' => $data['payer']['name'], 'password' => Str::random(48)]);
        $order = Order::updateOrCreate(['number' => $data['number']], ['details' => $data, 'user_id' => $user->id]);
        foreach ($data['items'] as $row) {
            $order->items()->updateOrCreate(['position' => $row['id']], OrderItem::columns($row));
        }
    }
}
