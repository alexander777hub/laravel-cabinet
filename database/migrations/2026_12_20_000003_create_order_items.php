<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['order_items', 'item_overrides'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                if ($table === 'order_items') {
                    $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                    $t->integer('position');
                    $t->unique(['order_id', 'position']);
                } else {
                    $t->foreignId('order_item_id')->constrained()->cascadeOnDelete();
                    $t->uuid('owner');
                    $t->integer('version')->default(0);
                    $t->unique(['owner', 'order_item_id']);
                }
                $t->string('client_name');
                $t->string('supplier_name')->nullable();
                $t->string('supplier_sku')->nullable();
                $t->integer('quantity');
                $t->string('unit', 16);
                $t->bigInteger('price_kopecks')->nullable();
                $t->bigInteger('line_total_kopecks')->nullable()->storedAs('quantity * price_kopecks');
                $t->string('shipping_eta')->nullable();
                $t->enum('status', ['pending', 'matched']);
            });
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("ALTER TABLE $table ADD CHECK (quantity BETWEEN 1 AND 1000000), ADD CHECK (price_kopecks BETWEEN 1 AND 900000000), ADD CHECK ((status='matched' AND supplier_name IS NOT NULL AND price_kopecks IS NOT NULL) OR (status='pending' AND supplier_name IS NULL AND supplier_sku IS NULL AND price_kopecks IS NULL AND shipping_eta IS NULL))");
            }
        }
        $order = DB::table('orders')->where('number', '853933')->first();
        if ($order) {
            foreach (json_decode($order->details, true, flags: JSON_THROW_ON_ERROR)['items'] as $row) {
                DB::table('order_items')->insert(['order_id' => $order->id, 'position' => $row['id'], 'client_name' => $row['clientName'], 'supplier_name' => $row['supplierName'], 'supplier_sku' => $row['supplierSku'], 'quantity' => $row['quantity'], 'unit' => $row['unit'], 'price_kopecks' => $row['unitPriceKopecks'], 'shipping_eta' => $row['shippingEta'], 'status' => $row['status']]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('item_overrides');
        Schema::dropIfExists('order_items');
    }
};
