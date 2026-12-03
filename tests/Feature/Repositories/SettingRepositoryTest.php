<?php

use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;

test('settings saved during a request are read back in the same request', function () {
    $settings = app(SettingRepository::class);
    $settings->save(SettingGroup::General, ['site_name' => 'Readora Lama']);
    expect($settings->group(SettingGroup::General)['site_name'])->toBe('Readora Lama');

    $settings->save(SettingGroup::General, ['site_name' => 'Readora Baru']);

    expect(app(SettingRepository::class)->group(SettingGroup::General)['site_name'])->toBe('Readora Baru');
});
