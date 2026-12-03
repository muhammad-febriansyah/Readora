<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Related books are now picked automatically, so manual picks are no longer stored.
     */
    public function up(): void
    {
        Schema::dropIfExists('book_related');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('book_related', function (Blueprint $table): void {
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_book_id')->constrained('books')->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->default(0);

            $table->primary(['book_id', 'related_book_id']);
        });
    }
};
