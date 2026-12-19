<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PublicationView extends Model
{
    use HasFactory;

    protected $fillable = [
        'publication_id',
        'user_id',
        'visitor_hash',
        'ip_hash',
        'user_agent',
    ];

    protected $hidden = ['id'];

    protected static function booted(): void
    {
        static::creating(function (PublicationView $view) {
            $view->public_id ??= 'pvi_' . Str::random(24);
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
