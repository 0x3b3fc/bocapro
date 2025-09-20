<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use Billable, HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = ['deleted_at'];

    /**
     * Get the user's cart.
     *
     * @return HasOne<Cart>
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Get or create the user's cart.
     */
    public function getCartAttribute(): Cart
    {
        return $this->cart()->firstOrCreate(['user_id' => $this->id]);
    }

    /**
     * Get the user's orders.
     *
     * @return HasMany<Order>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the user's interactions.
     *
     * @return HasMany<UserInteraction>
     */
    public function interactions(): HasMany
    {
        return $this->hasMany(UserInteraction::class);
    }

    /**
     * Get the user's AI recommendations.
     *
     * @return HasMany<AiRecommendation>
     */
    public function aiRecommendations(): HasMany
    {
        return $this->hasMany(AiRecommendation::class);
    }

    /**
     * Get the user's transactions.
     *
     * @return HasMany<Transaction>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the user's invoices.
     *
     * @return HasMany<Invoice>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Check if user is admin.
     */
    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    /**
     * Scope a query to only include admin users.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAdmin(Builder $query): Builder
    {
        return $query->where('is_admin', true);
    }

    /**
     * Scope a query to only include regular users.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('is_admin', false);
    }

    /**
     * Scope a query to only include verified users.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\User>  $query
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\User>
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->whereNotNull('email_verified_at');
    }

    /**
     * Get the user's full name.
     */
    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    /**
     * Get the user's initials.
     */
    public function getInitialsAttribute(): string
    {
        $names = explode(' ', $this->name);
        $initials = '';

        foreach ($names as $name) {
            if (strlen($name) > 0) {
                $initials .= strtoupper($name[0]);
            }
        }

        return $initials;
    }

    /**
     * Get the user's avatar URL.
     */
    public function getAvatarUrlAttribute(): string
    {
        $hash = md5(strtolower(trim($this->email)));

        return "https://www.gravatar.com/avatar/{$hash}?d=mp&s=200";
    }

    /**
     * Check if user has made a purchase.
     */
    public function hasMadePurchase(): bool
    {
        return $this->orders()->whereIn('status', ['delivered', 'shipped', 'processing'])->exists();
    }

    /**
     * Get total amount spent by user.
     */
    public function totalSpent(): float
    {
        return (float) $this->orders()
            ->whereIn('status', ['delivered', 'shipped', 'processing'])
            ->sum('total');
    }

    /**
     * Get user's order count.
     */
    public function orderCount(): int
    {
        return $this->orders()->count();
    }

    /**
     * Get user's completed order count.
     */
    public function completedOrderCount(): int
    {
        return $this->orders()->whereIn('status', ['delivered', 'shipped', 'processing'])->count();
    }

    /**
     * Check if user is a premium customer.
     */
    public function isPremiumCustomer(): bool
    {
        return $this->totalSpent() > 1000 || $this->orderCount() > 10;
    }

    /**
     * Check if user can access admin panel.
     */
    public function canAccessAdminPanel(): bool
    {
        return $this->isAdmin();
    }
}
