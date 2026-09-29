<?php

namespace App\Models;

use App\Enums\WholesaleStatus;
use App\Support\Locale;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

// wholesale_status, wholesale_approved_at and is_active are here for the admin panel's
// User CRUD; every public-facing update (registration, profile) validates its own narrow
// field list before calling fill(), so this does not open them to a customer.
#[Fillable(['name', 'email', 'phone', 'company_name', 'password', 'wholesale_status', 'wholesale_approved_at', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    public const ROLE_CUSTOMER = 'customer';

    /** Mirrors the column defaults so a freshly created model matches what the database holds. */
    protected $attributes = [
        'wholesale_status' => 'none',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'wholesale_status' => WholesaleStatus::class,
            'wholesale_approved_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** Only active admins and staff may enter the admin panel. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->hasAnyRole([self::ROLE_ADMIN, self::ROLE_STAFF]);
    }

    public function isWholesale(): bool
    {
        return $this->wholesale_status === WholesaleStatus::Approved;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    /** Emails and texts go out in the language the customer uses on the storefront. */
    public function preferredLocale(): ?string
    {
        return Locale::isSupported($this->locale) ? $this->locale : null;
    }
}
