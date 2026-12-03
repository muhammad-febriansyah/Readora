<?php

namespace App\Models;

use Database\Factories\UserLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The regency or city, province, and country a reader uses the app in, from the phone's own
 * geocoder after the reader allowed location. Only place names are kept.
 *
 * @property int $id
 * @property int $user_id
 * @property string|null $city
 * @property string|null $province
 * @property string|null $country
 * @property string|null $country_code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['city', 'province', 'country', 'country_code'])]
class UserLocation extends Model
{
    /** @use HasFactory<UserLocationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
