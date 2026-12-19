<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Comment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'publication_id',
        'user_id',
        'full_name',
        'email',
        'comment',
        'status',
        'parent_id',
        'likes_count',
        'reports_count',
        'replies_count',
        'wp_comment_id',
    ];

    protected function casts(): array
    {
        return [
            'likes_count' => 'integer',
            'reports_count' => 'integer',
            'replies_count' => 'integer',
            'wp_comment_id' => 'integer',
        ];
    }

    protected $hidden = [
        'id',
    ];

    protected static function booted(): void
    {
        static::creating(function (Comment $comment) {
            $comment->public_id ??= 'com_' . Str::random(24);
            $comment->wp_comment_id ??= 0;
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


    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(CommentLike::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class);
    }
}
