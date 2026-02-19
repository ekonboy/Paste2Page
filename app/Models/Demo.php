<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Demo extends Model
{
    protected $fillable = [
        'share_token',
        'status',
        'lang',
        'business_name',
        'page_title',
        'source_url',
        'raw_input',
        'import_notes',
        'structured_json',
        'manual_edits',
    ];

    protected $casts = [
        'import_notes' => 'array',
        'structured_json' => 'array',
        'manual_edits' => 'array',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(DemoAsset::class);
    }
}
