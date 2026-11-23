<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Settings\UpdateSiteSettingsAction;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Repositories\SettingRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingController extends Controller
{
    /**
     * Show one group of the site settings.
     */
    public function edit(SettingGroup $group, SettingRepository $settings): Response
    {
        return Inertia::render('admin/site-settings', [
            'group' => $group->value,
            'settings' => $settings->forAdmin($group),
        ]);
    }

    /**
     * Update one group of the site settings.
     */
    public function update(UpdateSiteSettingsRequest $request, SettingGroup $group, UpdateSiteSettingsAction $updateSettings): RedirectResponse
    {
        $updateSettings->handle($group, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings saved.')]);

        return to_route('admin.settings.edit', $group);
    }
}
