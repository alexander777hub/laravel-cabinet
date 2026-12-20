<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained();
            $table->uuid('owner');
            $table->string('stage')->default('processing');
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
            $table->unique(['order_id', 'owner']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_states');
    }
};
