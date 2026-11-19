<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityTemplate extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_rhk_id',
        'judul_kegiatan',
        'satuan_output',
        'used_count',
        'last_used_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'used_count' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * The RHK that generated this template.
     */
    public function userRhk(): BelongsTo
    {
        return $this->belongsTo(UserRhk::class);
    }

    /**
     * Daily logs created from this template.
     */
    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }
}
