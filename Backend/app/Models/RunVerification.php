<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunVerification extends Model
{
    protected $fillable = [
        'spddata_id',
        'user_id',
        'status',
        'notes',
    ];

    public function spddata(): BelongsTo
    {
        return $this->belongsTo(Spddata::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
