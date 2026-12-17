<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** A shop customer (the "web" guard). */
class User extends Authenticatable
{
    use LogsAdminActivity, Notifiable, SoftDeletes;

    protected $fillable = ['name', 'email', 'phone', 'date_of_birth', 'birthday_wishes', 'password', 'avatar', 'status'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'date_of_birth' => 'date',
            'birthday_wishes' => 'boolean',
            'last_birthday_wish_year' => 'integer',
        ];
    }

    /** Days until the next birthday (0 = today), or null if we don't know it. */
    public function daysToBirthday(): ?int
    {
        if (! $this->date_of_birth) {
            return null;
        }

        $today = today();
        $next = $this->date_of_birth->copy()->year($today->year);

        if ($this->date_of_birth->format('m-d') === '02-29' && ! $today->isLeapYear()) {
            $next = $today->copy()->month(2)->day(28);
        }

        if ($next->lt($today)) {
            $next->addYear();
        }

        return (int) $today->diffInDays($next);
    }

    public function isBlocked(): bool
    {
        return $this->status === UserStatus::Blocked;
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }
}
