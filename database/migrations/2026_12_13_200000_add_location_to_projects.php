<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Where the project is (typed by hand: district, village, street...). */
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'location')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('location', 255)->nullable()->after('client_account_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('projects', 'location')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }
    }
};
