<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'email_verified_at',
        'phone_verified_at',
        'privacy_consent_at',
        'push_enabled',
        'avatar_path',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'privacy_consent_at' => 'datetime',
            'push_enabled' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasOne<ClientProfile, $this>
     */
    public function clientProfile(): HasOne
    {
        return $this->hasOne(ClientProfile::class);
    }

    /**
     * @return HasOne<TradespersonProfile, $this>
     */
    public function tradespersonProfile(): HasOne
    {
        return $this->hasOne(TradespersonProfile::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function clientBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function tradespersonBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'tradesperson_id');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'tradesperson_id');
    }

    /**
     * Property listings published by this user (tradespeople only).
     *
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /**
     * @return HasOne<AgentProfile, $this>
     */
    public function agentProfile(): HasOne
    {
        return $this->hasOne(AgentProfile::class);
    }

    /**
     * Published listings of this user (real-estate agent or professional).
     *
     * @return HasMany<Property, $this>
     */
    public function publishedProperties(): HasMany
    {
        return $this->hasMany(Property::class)->where('status', \App\Enums\PropertyStatus::Published->value);
    }

    /**
     * Favourites (services, properties, agents) of this client.
     *
     * @return HasMany<Favorite, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * @return HasMany<DeviceToken, $this>
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::Client;
    }

    public function isTradesperson(): bool
    {
        return $this->role === UserRole::Tradesperson;
    }

    public function isAgent(): bool
    {
        return $this->role === UserRole::Agent;
    }

    /**
     * Professionals and real-estate agents publish property listings.
     */
    public function canPublishProperties(): bool
    {
        return $this->isTradesperson() || $this->isAgent();
    }

    /**
     * The roles this person can switch to: one per profile they own, so a
     * single account serves all three spaces without duplicated accounts.
     *
     * @return list<UserRole>
     */
    public function availableRoles(): array
    {
        if ($this->role === UserRole::Admin) {
            return [UserRole::Admin];
        }

        $this->loadMissing(['clientProfile', 'tradespersonProfile', 'agentProfile']);

        $roles = [];

        if ($this->clientProfile !== null) {
            $roles[] = UserRole::Client;
        }

        if ($this->tradespersonProfile !== null) {
            $roles[] = UserRole::Tradesperson;
        }

        if ($this->agentProfile !== null) {
            $roles[] = UserRole::Agent;
        }

        // The role in use is always listed, even for an account without profile row.
        if (! in_array($this->role, $roles, true)) {
            $roles[] = $this->role;
        }

        return $roles;
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Professionals this client saved as favourites.
     *
     * @return BelongsToMany<User, $this>
     */
    public function favoriteTradespeople(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'favorite_tradespeople', 'client_id', 'tradesperson_id')->withTimestamps();
    }

    /**
     * App inbox rows (separate from Laravel's Notifiable database notifications).
     *
     * @return HasMany<Notification, $this>
     */
    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * @return HasMany<OtpCode, $this>
     */
    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    public function isVerified(): bool
    {
        // With verification switched off (the default) nobody has to confirm a contact.
        if (! config('bimyou.verification.required')) {
            return true;
        }

        return $this->email_verified_at !== null || $this->phone_verified_at !== null;
    }

    public function markContactVerified(string $channel): void
    {
        $attribute = $channel === 'phone' ? 'phone_verified_at' : 'email_verified_at';

        if ($this->{$attribute} === null) {
            $this->forceFill([$attribute => now()])->save();
        }
    }

    public function loadAuthProfile(): static
    {
        // All the profiles the person owns: the app needs them to offer the
        // switch between spaces.
        if ($this->role === UserRole::Admin) {
            return $this;
        }

        return $this->load(['clientProfile', 'tradespersonProfile', 'agentProfile']);
    }

    public static function findByContact(?string $email, ?string $phone): ?self
    {
        return static::query()
            ->when($email, fn ($query) => $query->where('email', $email))
            ->when($phone, fn ($query) => $query->where('phone', $phone))
            ->first();
    }
}
