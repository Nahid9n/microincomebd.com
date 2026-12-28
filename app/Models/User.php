<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    public const MARKETPLACE_ROLES = ['worker', 'client'];

    use HasFactory, HasPublicUlid, Notifiable;
    use HasRoles {
        hasPermissionTo as protected spatieHasPermissionTo;
    }

    // status is deliberately not mass assignable
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->referral_code ??= Str::upper(Str::random(10));
        });
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class);
    }

    public function postedJobs(): HasMany
    {
        return $this->hasMany(MicroJob::class, 'client_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(JobSubmission::class, 'worker_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function referralsMade(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    public function referralReceived(): HasOne
    {
        return $this->hasOne(Referral::class, 'referred_id');
    }

    public function isStaff(): bool
    {
        return $this->roles->pluck('name')->diff(self::MARKETPLACE_ROLES)->isNotEmpty();
    }

    /** Spatie calls this for every permission check. Suspended users may still ask for help. */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        $allowed = $this->status === UserStatus::Active
            || ($this->status === UserStatus::Suspended && $permission === 'tickets.create');

        return $allowed && $this->spatieHasPermissionTo($permission, $guardName);
    }
}
