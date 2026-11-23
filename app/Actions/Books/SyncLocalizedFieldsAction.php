<?php

namespace App\Actions\Books;

use App\Enums\ContentLocale;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SyncLocalizedFieldsAction
{
    /**
     * Save the filled locales of a translation relation and remove the emptied ones.
     *
     * @param  HasMany<*, *>  $relation
     * @param  array<string, array<string, ?string>>  $translations
     * @param  list<string>  $fields
     */
    public function handle(HasMany $relation, array $translations, array $fields): void
    {
        foreach (ContentLocale::cases() as $locale) {
            $values = [];

            foreach ($fields as $field) {
                $value = trim((string) ($translations[$locale->value][$field] ?? ''));
                $values[$field] = $value === '' ? null : $value;
            }

            if (array_filter($values, fn (?string $value): bool => $value !== null) === []) {
                (clone $relation)->where('locale', $locale->value)->delete();

                continue;
            }

            (clone $relation)->updateOrCreate(['locale' => $locale->value], $values);
        }
    }
}
