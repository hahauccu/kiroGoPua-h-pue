<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SHARE-REQ-001: shared readings. Only column types that SQLite and MySQL both support.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('set', 32);
            $table->unsignedTinyInteger('stick_number');
            $table->string('name', 40)->nullable();
            $table->timestamp('confirmed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
