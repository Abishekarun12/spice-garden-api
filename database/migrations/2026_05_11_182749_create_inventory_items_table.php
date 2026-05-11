<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // database/migrations/xxxx_create_inventory_items_table.php
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category'); // Protein, Vegetable, Grain, Spice, Dairy, Oil
            $table->decimal('current_stock', 10, 3);
            $table->decimal('min_stock_level', 10, 3);
            $table->string('unit'); // kg, L, piece
            $table->decimal('unit_cost', 10, 2);
            $table->date('last_updated');
            $table->timestamps();
        });

        // Stock movement log
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['purchase', 'usage', 'waste', 'adjustment']);
            $table->decimal('quantity', 10, 3);
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
