<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The changes the mobile app sent through the website's own actions, by the uuid the phone gave them:
 * a change sent twice is answered from here and not done again, and later changes made offline can
 * point at a row this one created ({ref:uuid}).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_ops', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->index();
            $table->string('method', 10);
            $table->string('path');
            $table->string('creates')->nullable();
            $table->unsignedBigInteger('result_id')->nullable();
            $table->unsignedSmallInteger('status')->default(200);
            $table->json('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_ops');
    }
};
