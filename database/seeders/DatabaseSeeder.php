<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Offer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(base_path('order.json')), true, flags: JSON_THROW_ON_ERROR);
        $user = User::firstOrCreate(['email' => 'buyer@example.com'], ['name' => $data['payer']['name'], 'password' => Str::random(48)]);
        DB::transaction(function () use ($data, $user) {
            $order = Order::whereUserId($user->id)->where('is_demo', true)->orderBy('id')->first()
                ?? Order::create([
                    'number' => $data['number'], 'details' => $data, 'user_id' => $user->id,
                    'is_demo' => true, 'initial_stage' => 'processing',
                ]);
            foreach ($data['items'] as $row) {
                $order->items()->firstOrCreate(['position' => $row['id']], OrderItem::columns($row));
            }
            if (! DB::table('order_documents')->where('order_id', $order->id)->exists()) {
                DB::table('order_documents')->insert([
                    'order_id' => $order->id,
                    'signature' => Offer::invoiceSignature(Offer::make($data, 'processing')),
                    'pdf_base64' => base64_encode(file_get_contents(base_path($data['invoice']['filename']))),
                ]);
                DB::afterCommit(fn () => Cache::forget("invoice:signature:$order->id"));
            }
        });
    }
}
