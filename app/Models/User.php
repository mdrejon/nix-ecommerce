<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Modules\MediaManager\Models\Media;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use SoftDeletes;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'avatar_id',
        'designation',
        'gender',
        'birthday',
        'status',
        'locale',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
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
            'phone_verified_at' => 'datetime',
            'birthday' => 'date',
            'status' => UserStatus::class,
            'gender' => Gender::class,
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function downloadPermissions(): HasMany
    {
        return $this->hasMany(DownloadPermission::class);
    }

    public function wallet(): MorphOne
    {
        return $this->morphOne(Wallet::class, 'owner');
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['super-admin', 'admin'])
            || $this->roles()->where('panel', 'admin')->exists();
    }

    public function isVendor(): bool
    {
        return $this->hasAnyRole(['vendor', 'vendor-staff'])
            || DB::table('vendor_user')->where('user_id', $this->id)->exists();
    }

    public function currentVendor(): ?object
    {
        $vendorId = session('current_vendor_id');

        $query = DB::table('vendors')
            ->join('vendor_user', 'vendor_user.vendor_id', '=', 'vendors.id')
            ->where('vendor_user.user_id', $this->id)
            ->whereNull('vendors.deleted_at')
            ->select('vendors.*', 'vendor_user.role as member_role');

        if ($vendorId) {
            $selected = (clone $query)->where('vendors.id', $vendorId)->first();
            if ($selected !== null) {
                return $selected;
            }
        }

        return $query->orderBy('vendor_user.id')->first();
    }
}
