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
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('unit')->nullable(); // meter, piece, roll, etc.

            // Default prices per unit
            $table->decimal('purchase_price', 20, 2)->default(0); // default purchase price
            $table->decimal('sale_price', 20, 2)->default(0);     // default sale price
            $table->foreignId('currency_id')->constrained('currencies');
            // Live stock in this unit
            $table->decimal('available_items', 20, 2)->default(0); // current quantity in stock

            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
