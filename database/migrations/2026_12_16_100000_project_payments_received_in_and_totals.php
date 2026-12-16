<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1. A project payment remembers the safe it was received in (it was always account 1,
     *    which may not exist).
     * 2. Every project's stored totals are worked out again from its records (they could drift).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('project_payments', 'received_in_account_id')) {
            Schema::table('project_payments', function (Blueprint $table) {
                $table->unsignedBigInteger('received_in_account_id')->nullable()->after('currency_id');
            });
        }

        foreach (\App\Models\Project::all() as $project) {
            $project->syncTotals();
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('project_payments', 'received_in_account_id')) {
            Schema::table('project_payments', function (Blueprint $table) {
                $table->dropColumn('received_in_account_id');
            });
        }
    }
};
