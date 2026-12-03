<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where each reader uses the app, as place names the phone worked out. One row per reader,
     * replaced when the phone sends a newer place. Coordinates are never stored.
     */
    public function up(): void
    {
        Schema::create('user_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('city', 120)->nullable();
            $table->string('province', 120)->nullable();
            $table->string('country', 120)->nullable();
            $table->char('country_code', 2)->nullable()->index();
            $table->timestamps();

            $table->index(['country_code', 'province']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_locations');
    }
};
