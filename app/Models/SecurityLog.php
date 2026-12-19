<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    protected $table = 'security_logs';

    protected $fillable = [
        'event',
        'form_key',
        'severity',
        'ip_hash',
        'user_agent_hash',
        'metadata',
        'created_at',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
