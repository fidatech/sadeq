<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A purchase on credit is not paid from any account: the form and the controller already leave
 * paid_from_account_id empty then (required_if:payment_status,paid), but the column refused it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_purchases', function (Blueprint $table) {
            $table->unsignedBigInteger('paid_from_account_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('material_purchases', function (Blueprint $table) {
            $table->unsignedBigInteger('paid_from_account_id')->nullable(false)->change();
        });
    }
};
