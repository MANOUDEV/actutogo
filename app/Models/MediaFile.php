<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MediaFile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wp_media_id',
        'wp_post_id',
        'wp_author_id',
        'media_type_id',
        'user_id',
        'name',
        'original_name',
        'slug',
        'file_path',
        'file_url',
        'mime_type',
        'file_extension',
        'file_size',
        'alt_text',
        'title',
        'caption',
        'description',
        'width',
        'height',
        'metadata',
        'is_external',
        'is_active',
    ];

    protected $hidden = [
        'id',
    ];

    protected function casts(): array
    {
        return [
            'wp_media_id' => 'integer',
            'wp_post_id' => 'integer',
            'wp_author_id' => 'integer',
            'media_type_id' => 'integer',
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'metadata' => 'array',
            'is_external' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MediaFile $mediaFile) {
            $mediaFile->public_id ??= 'med_' . Str::random(24);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mediaType(): BelongsTo
    {
        return $this->belongsTo(MediaType::class);
    }

    public function publications(): BelongsToMany
    {
        return $this->belongsToMany(Publication::class, 'media_file_publication')
            ->withPivot([
                'id',
                'position',
                'is_featured',
                'caption',
            ])
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function coverPublications(): HasMany
    {
        return $this->hasMany(Publication::class, 'cover_media_id');
    }
 
}
