<?php

use App\Repositories\SettingRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The OpenAI key now comes from OPENAI_API_KEY in .env, so the encrypted copy in settings is no longer read.
     */
    public function up(): void
    {
        DB::table('settings')->where('group', 'ai')->where('key', 'openai_api_key')->delete();
        Cache::forget(SettingRepository::CACHE_KEY);
    }

    /**
     * The deleted key cannot be restored; set OPENAI_API_KEY instead.
     */
    public function down(): void
    {
        //
    }
};
