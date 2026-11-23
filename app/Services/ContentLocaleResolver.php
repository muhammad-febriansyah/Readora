<?php

namespace App\Services;

use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;
use Illuminate\Http\Request;

class ContentLocaleResolver
{
    public function __construct(private SettingRepository $settings) {}

    /**
     * Pick the content language from the query string, the Accept-Language header, or the site default.
     */
    public function resolve(Request $request): ContentLocale
    {
        $requested = $request->query('locale');

        if (is_string($requested) && ($locale = ContentLocale::tryFrom(strtolower($requested))) !== null) {
            return $locale;
        }

        $preferred = $request->getPreferredLanguage(ContentLocale::values());
        $hasHeader = $request->headers->has('Accept-Language');

        if ($hasHeader && $preferred !== null && ($locale = ContentLocale::tryFrom(substr($preferred, 0, 2))) !== null) {
            return $locale;
        }

        return ContentLocale::from($this->settings->group(SettingGroup::Content)['default_locale']);
    }
}
