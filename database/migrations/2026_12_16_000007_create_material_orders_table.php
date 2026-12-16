<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('item_id')->constrained('items')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('supplier')->nullable();
            $table->integer('quantity');
            $table->integer('received_qty')->default(0);
            $table->date('expected_date')->nullable();
            $table->enum('status', ['ordered', 'received', 'cancelled'])->default('ordered');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_orders');
    }
};
