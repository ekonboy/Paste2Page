<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $fillable = [
        'name',
        'subject',
        'html_body',
    ];

    public function sends(): HasMany
    {
        return $this->hasMany(EmailSend::class);
    }
}
