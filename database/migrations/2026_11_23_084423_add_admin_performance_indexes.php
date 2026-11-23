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
        Schema::table('books', function (Blueprint $table): void {
            $table->rawIndex('managed_at desc, title', 'books_admin_list_index');
            $table->rawIndex('status, managed_at desc, title', 'books_admin_status_list_index');
            $table->index('updated_at');
            $table->index('author');
        });

        Schema::table('summary_audio', function (Blueprint $table): void {
            $table->index(['status', 'updated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('summary_audio', function (Blueprint $table): void {
            $table->dropIndex(['status', 'updated_at']);
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex('books_admin_list_index');
            $table->dropIndex('books_admin_status_list_index');
            $table->dropIndex(['updated_at']);
            $table->dropIndex(['author']);
        });
    }
};
