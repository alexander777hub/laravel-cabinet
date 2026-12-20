<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('number')->unique();
            $t->jsonb('details');
            $t->timestamps();
        });
        Schema::create('notes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('order_id')->constrained();
            $t->uuid('owner');
            $t->text('body');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['order_id', 'owner']);
        });
        Schema::create('operations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->uuid('owner')->index();
            $t->string('action');
            $t->jsonb('payload');
            $t->string('status')->default('pending')->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations');
        Schema::dropIfExists('notes');
        Schema::dropIfExists('orders');
    }
};
