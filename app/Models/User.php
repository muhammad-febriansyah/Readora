<?php

namespace App\Models;

use App\Enums\AffiliateStatus;
use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $locale
 * @property string|null $last_device_id
 * @property string|null $avatar
 * @property-read string|null $avatar_url
 * @property UserRole $role
 * @property Carbon|null $deactivated_at
 * @property bool $show_on_leaderboard
 * @property Carbon|null $community_rules_accepted_at
 * @property Carbon|null $photos_trusted_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'phone', 'address'])]
#[Hidden(['password', 'phone', 'address', 'avatar', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
#[Appends(['avatar_url'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'role' => 'user',
    ];

    /**
     * Keep commission records but stop the referral code, then remove the stored avatar once the account is gone.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            CommentPhoto::deleteFilesOf(CommentPhoto::query()->whereHas('comment', fn ($query) => $query->where('user_id', $user->id)));
            Affiliate::query()->where('user_id', $user->id)->update(['status' => AffiliateStatus::Suspended]);
        });

        static::deleted(function (User $user): void {
            $avatar = $user->avatar;

            if ($avatar !== null) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($avatar));
            }
        });
    }

    /**
     * The language of the reader's app, so emails arrive in it.
     */
    public function preferredLocale(): string
    {
        return $this->locale ?? (string) config('app.locale');
    }

    /**
     * Send the branded verification email through the queue.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * Send the branded password reset email through the queue.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return HasMany<AiConversation, $this>
     */
    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Categories the reader picked, used to recommend books.
     *
     * @return BelongsToMany<Category, $this>
     */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'user_interests')->withTimestamps();
    }

    /**
     * Where the reader uses the app, when they allowed location on their phone.
     *
     * @return HasOne<UserLocation, $this>
     */
    public function location(): HasOne
    {
        return $this->hasOne(UserLocation::class);
    }

    public function hasActiveMembership(): bool
    {
        return $this->memberships()->currentlyActive()->exists();
    }

    /**
     * The public URL of the stored avatar. Partial selects without the column resolve to null.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $avatar = $this->attributes['avatar'] ?? null;

            return $avatar === null ? null : Storage::disk('public')->url($avatar);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'deactivated_at' => 'datetime',
            'community_rules_accepted_at' => 'datetime',
            'photos_trusted_at' => 'datetime',
            'show_on_leaderboard' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
