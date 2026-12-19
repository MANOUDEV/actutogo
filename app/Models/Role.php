<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Role extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'role_type',
        'description',
        'is_active',
        'public_id',
    ];

    protected $hidden = [
        'id',
    ];

    protected function casts(): array
    {
        return [
            'role_type' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Role $role) {
            $role->public_id ??= 'rol_' . Str::random(24);
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
