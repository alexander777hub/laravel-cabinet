<?php

use App\Offer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
            $table->string('initial_stage')->default('received');
            $table->index(['user_id', 'is_demo']);
        });

        Schema::create('order_documents', function (Blueprint $table) {
            $table->foreignId('order_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('signature', 64);
            $table->text('pdf_base64');
        });

        // Identify the existing demo using the original import fixture once.
        $source = json_decode(file_get_contents(base_path('order.json')), true, flags: JSON_THROW_ON_ERROR);
        $order = DB::table('orders')->where('number', $source['number'])->first();
        if ($order) {
            DB::table('orders')->where('id', $order->id)->update(['is_demo' => true, 'initial_stage' => 'processing']);
            DB::table('order_documents')->insert([
                'order_id' => $order->id,
                'signature' => Offer::invoiceSignature(Offer::make($source, 'processing')),
                'pdf_base64' => base64_encode(file_get_contents(base_path($source['invoice']['filename']))),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_documents');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'is_demo']);
            $table->dropColumn(['is_demo', 'initial_stage']);
        });
    }
};
