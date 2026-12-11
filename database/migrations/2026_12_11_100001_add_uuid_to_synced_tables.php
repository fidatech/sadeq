<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rows made in the mobile app carry the id the phone gave them, so that a change sent
 * twice (a lost connection, a retry) is saved once. Rows made on the website leave it empty.
 */
return new class extends Migration
{
    private array $tables = ['accounts', 'transactions', 'expenses'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            if (! Schema::hasColumn($name, 'uuid')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->uuid('uuid')->nullable()->unique();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            if (Schema::hasColumn($name, 'uuid')) {
                Schema::table($name, function (Blueprint $table) use ($name) {
                    $table->dropUnique($name.'_uuid_unique');
                    $table->dropColumn('uuid');
                });
            }
        }
    }
};
