<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('author')->constrained()->restrictOnDelete();
            $table->foreignId('sub_category_id')->nullable()->after('category_id')->constrained()->restrictOnDelete();
        });

        $this->moveCategoryNamesToTables();

        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable(false)->change();
            $table->dropIndex(['category']);
            $table->dropIndex(['main_category']);
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['category', 'main_category', 'sub_category']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * The upstream `category` value is not kept, so it is restored from the main category.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('category')->nullable()->after('author');
            $table->string('main_category')->nullable()->after('category');
            $table->string('sub_category')->nullable()->after('main_category');
        });

        foreach (DB::table('categories')->get(['id', 'name']) as $category) {
            DB::table('books')->where('category_id', $category->id)->update([
                'category' => $category->name,
                'main_category' => $category->name,
            ]);
        }

        foreach (DB::table('sub_categories')->get(['id', 'name']) as $subCategory) {
            DB::table('books')->where('sub_category_id', $subCategory->id)->update(['sub_category' => $subCategory->name]);
        }

        Schema::table('books', function (Blueprint $table) {
            $table->string('category')->nullable(false)->index()->change();
            $table->string('main_category')->nullable(false)->index()->change();
            $table->dropConstrainedForeignId('sub_category_id');
            $table->dropConstrainedForeignId('category_id');
        });
    }

    /**
     * Create one row per distinct name and point every book at it.
     */
    private function moveCategoryNamesToTables(): void
    {
        $now = now();

        foreach (DB::table('books')->distinct()->orderBy('main_category')->pluck('main_category') as $categoryName) {
            $categoryId = DB::table('categories')->insertGetId([
                'name' => $categoryName,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('books')->where('main_category', $categoryName)->update(['category_id' => $categoryId]);

            $subCategoryNames = DB::table('books')
                ->where('main_category', $categoryName)
                ->whereNotNull('sub_category')
                ->distinct()
                ->orderBy('sub_category')
                ->pluck('sub_category');

            foreach ($subCategoryNames as $subCategoryName) {
                $subCategoryId = DB::table('sub_categories')->insertGetId([
                    'category_id' => $categoryId,
                    'name' => $subCategoryName,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('books')
                    ->where('main_category', $categoryName)
                    ->where('sub_category', $subCategoryName)
                    ->update(['sub_category_id' => $subCategoryId]);
            }
        }
    }
};
