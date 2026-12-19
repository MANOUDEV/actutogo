<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Publication extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wp_post_id',
        'title',
        'short_title',
        'slug',
        'content',
        'excerpt',
        'short_content',
        'source',
        'status',
        'views_count',
        'comments_count',
        'likes_count',
        'shares_count',
        'published_at',
        'publication_type_id',
        'cover_media_id',
        'user_id',
        'author_id',
    ];

    protected $hidden = [
        'id',
    ];

    protected function casts(): array
    {
        return [
            'wp_post_id' => 'integer',
            'views_count' => 'integer',
            'comments_count' => 'integer',
            'likes_count' => 'integer',
            'shares_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Publication $publication) {
            $publication->public_id ??= 'pub_' . Str::random(24);

            $baseSlug = Str::slug($publication->slug ?: $publication->title) ?: 'article';
            $slug = $baseSlug;
            $counter = 2;

            while (static::withTrashed()->where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            $publication->slug = $slug;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function publicationType(): BelongsTo
    {
        return $this->belongsTo(PublicationType::class);
    }

    public function mediaFiles(): BelongsToMany
    {
        return $this->belongsToMany(MediaFile::class, 'media_file_publication')
            ->withPivot([
                'id',
                'position',
                'is_featured',
                'caption',
            ])
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'cover_media_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_publication')
            ->withTimestamps();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'publication_tag')
            ->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(PublicationView::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(PublicationLike::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(PublicationShare::class);
    }
}
