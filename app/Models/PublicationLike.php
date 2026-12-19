<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PublicationLike extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'publication_id',
        'user_id',
        'visitor_hash',
    ];

    protected $hidden = ['id'];

    protected static function booted(): void
    {
        static::creating(function (PublicationLike $like) {
            $like->public_id ??= 'pli_' . Str::random(24);
        });
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
