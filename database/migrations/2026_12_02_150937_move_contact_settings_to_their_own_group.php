<?php

use App\Repositories\SettingRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Where each contact setting lived before it moved to the Contact group.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const array MOVES = [
        'email' => ['general', 'contact_email'],
        'whatsapp' => ['social', 'whatsapp'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::MOVES as $key => [$oldGroup, $oldKey]) {
            DB::table('settings')->where('group', $oldGroup)->where('key', $oldKey)->update(['group' => 'contact', 'key' => $key]);
        }

        Cache::forget(SettingRepository::CACHE_KEY);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::MOVES as $key => [$oldGroup, $oldKey]) {
            DB::table('settings')->where('group', 'contact')->where('key', $key)->update(['group' => $oldGroup, 'key' => $oldKey]);
        }

        Cache::forget(SettingRepository::CACHE_KEY);
    }
};
