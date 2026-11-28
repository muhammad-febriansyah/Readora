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
        Schema::create('summary_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('summary_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('status', 16);
            $table->text('notes')->nullable();
            $table->json('chapters')->nullable();
            $table->string('model')->nullable();
            $table->string('error_message')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['summary_id', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('summary_drafts');
    }
};
