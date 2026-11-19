<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'created_by',
        'activity_template_id',
        'tanggal_kegiatan',
        'final_narasi',
        'kuantitas',
        'link_simadu',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'kuantitas' => 'integer',
        ];
    }

    /**
     * The ASN this log belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The account that recorded this log (could be an admin assistant).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The template this log was generated from, if any.
     */
    public function activityTemplate(): BelongsTo
    {
        return $this->belongsTo(ActivityTemplate::class);
    }
}
