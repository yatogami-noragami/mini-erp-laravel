<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnUpdate()->restrictOnDelete();
            $table->integer('qty');
            $table->enum('direction', ['in', 'out']);
            $table->enum('reason', ['receive', 'complete', 'ship', 'adjust', 'issue']);
            $table->string('ref_type')->nullable();
            $table->string('ref_code')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['item_id', 'created_at']);
            $table->index(['ref_type', 'ref_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
