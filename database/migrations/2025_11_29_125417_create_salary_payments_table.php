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
        Schema::create('salary_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('cash_account_id');     // debit (cash)
            $table->unsignedBigInteger('employee_account_id'); // credit (employee account)

            $table->date('payment_date');
            $table->integer('present_days')->default(0);
            $table->integer('half_days')->default(0);
            $table->integer('absent_days')->default(0);

            $table->decimal('salary_amount', 15, 2);
            $table->string('month');
            $table->string('year');

            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_payments');
    }
};
