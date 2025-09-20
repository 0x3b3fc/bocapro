<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRecommendation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'session_id',
        'recommendations_json',
        'context',
        'input_data',
        'expires_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'recommendations_json' => 'array',
        'input_data' => 'array',
        'expires_at' => 'datetime',
    ];

    /**
     * Get the user that owns the recommendation.
     *
     * @return BelongsTo<User, AiRecommendation>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get non-expired recommendations.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    public function scopeNotExpired(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('expires_at', '>', now());
    }

    /**
     * Get cached recommendations for a user/session and context.
     */
    public static function getCached(
        ?User $user,
        ?string $sessionId,
        string $context
    ): ?self {
        return self::where(function ($query) use ($user, $sessionId) {
            if ($user) {
                $query->where('user_id', $user->id);
            } else {
                $query->where('session_id', $sessionId);
            }
        })
            ->where('context', $context)
            ->notExpired()
            ->latest()
            ->first();
    }

    /**
     * Store new recommendations.
     */
    public static function store(
        ?User $user,
        ?string $sessionId,
        string $context,
        array $recommendations,
        ?array $inputData = null,
        int $cacheMinutes = 60
    ): self {
        return self::create([
            'user_id' => $user?->id,
            'session_id' => $sessionId,
            'context' => $context,
            'recommendations_json' => $recommendations,
            'input_data' => $inputData,
            'expires_at' => now()->addMinutes($cacheMinutes),
        ]);
    }
}
