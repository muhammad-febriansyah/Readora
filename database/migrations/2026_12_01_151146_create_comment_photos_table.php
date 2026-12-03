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
        Schema::create('comment_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_comment_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestamp('approved_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('community_rules_accepted_at')->nullable();
            $table->timestamp('photos_trusted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comment_photos');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['community_rules_accepted_at', 'photos_trusted_at']);
        });
    }
};
