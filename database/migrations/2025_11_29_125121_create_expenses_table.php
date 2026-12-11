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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->enum('expense_type', ['company', 'personal', 'project'])->default('company')->index();
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();

            // From where the money is paid (Cash / Bank / Safe account)
            $table->foreignId('paid_from_account_id')->constrained('accounts');

            // Vendor / supplier (AccountSubCategory = Vendor)
            $table->foreignId('vendor_account_id')->nullable()->constrained('accounts')->nullOnDelete();

            $table->foreignId('currency_id')->constrained('currencies');
            $table->decimal('amount', 20, 2);
            $table->date('expense_date')->index();
            $table->text('description')->nullable();
            $table->string('attachment_path')->nullable();

            // Link to accounting entry
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();

            $table->enum('status', ['pending', 'approved', 'paid', 'cancelled'])->default('approved')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['expense_type', 'project_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
