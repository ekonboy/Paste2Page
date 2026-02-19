<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class DemoAsset extends Model
{
    protected $fillable = [
        'demo_id',
        'asset_id',
        'role',
        'original_url',
        'stored_path',
        'alt',
        'notes',
        'sort_order',
    ];

    public function demo(): BelongsTo
    {
        return $this->belongsTo(Demo::class);
    }
}
