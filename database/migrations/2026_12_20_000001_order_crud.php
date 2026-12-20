<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->uuid('owner')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->index(['user_id', 'owner']);
        });
        Schema::table('operations', function (Blueprint $t) {
            $t->unsignedBigInteger('order_id')->nullable()->change();
            $t->string('number')->nullable();
            $t->index('order_id');
        });
    }

    public function down(): void
    {
        if (DB::table('orders')->whereNotNull('owner')->exists() || DB::table('operations')->whereNull('order_id')->exists()) {
            throw new RuntimeException('Archive custom orders and operations before rollback.');
        }
        Schema::table('operations', function (Blueprint $t) {
            $t->dropIndex(['order_id']);
            $t->dropColumn('number');
            $t->unsignedBigInteger('order_id')->nullable(false)->change();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['user_id', 'owner']);
            $t->dropColumn(['owner', 'version']);
        });
    }
};
