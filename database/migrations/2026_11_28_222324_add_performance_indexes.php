<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index the columns the catalog, analytics, leaderboard and admin lists filter and sort on.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->index(['status', 'created_at', 'id'], 'books_status_newest_index');
            $table->index(['status', 'rating', 'rating_count'], 'books_status_rating_index');
            $table->index(['status', 'rating_count'], 'books_status_popular_index');
            $table->index(['category_id', 'status'], 'books_category_status_index');
        });

        Schema::table('reading_progress', function (Blueprint $table): void {
            $table->index(['completed_at', 'user_id'], 'reading_progress_completed_user_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'created_at'], 'users_role_created_at_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['status', 'paid_at'], 'orders_status_paid_at_index');
            $table->index(['status', 'expires_at'], 'orders_status_expires_at_index');
            $table->index('created_at', 'orders_created_at_index');
        });

        Schema::table('summary_translations', function (Blueprint $table): void {
            $table->index('updated_at', 'summary_translations_updated_at_index');
        });
    }

    /**
     * Drop the indexes again.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex('books_status_newest_index');
            $table->dropIndex('books_status_rating_index');
            $table->dropIndex('books_status_popular_index');
        });

        Schema::table('books', function (Blueprint $table): void {
            // MySQL drops the foreign key's own index once the composite covers category_id, so restore it first.
            if (! collect(Schema::getIndexes('books'))->contains(fn (array $index): bool => $index['columns'] === ['category_id'])) {
                $table->index('category_id', 'books_category_id_foreign');
            }
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex('books_category_status_index');
        });

        Schema::table('reading_progress', function (Blueprint $table): void {
            $table->dropIndex('reading_progress_completed_user_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_created_at_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_status_paid_at_index');
            $table->dropIndex('orders_status_expires_at_index');
            $table->dropIndex('orders_created_at_index');
        });

        Schema::table('summary_translations', function (Blueprint $table): void {
            $table->dropIndex('summary_translations_updated_at_index');
        });
    }
};
