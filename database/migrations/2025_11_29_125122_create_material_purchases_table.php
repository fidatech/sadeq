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
        Schema::create('material_purchases', function (Blueprint $table) {
            $table->id();

            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();

            $table->decimal('quantity', 20, 2);

            // Purchase & sale prices per unit (at the time of this purchase)
            $table->decimal('purchase_price', 20, 2);      // unit purchase price
            $table->decimal('sale_price', 20, 2)->default(0); // planned unit sale price

            $table->decimal('total_cost', 20, 2);

            $table->foreignId('currency_id')->constrained('currencies');
            $table->foreignId('vendor_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('paid_from_account_id')->constrained('accounts');
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->date('purchase_date')->index();
            $table->text('notes')->nullable();
            $table->enum('payment_status', ['paid', 'credit'])->default('paid');
            $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['material_id', 'project_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_purchases');
    }
};
