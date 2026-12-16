<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bom_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bom_id')->constrained('boms')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('part_item_id')->constrained('items')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('qty_per_unit', 10, 2);
            $table->timestamps();

            $table->unique(['bom_id', 'part_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bom_items');
    }
};
