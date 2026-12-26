<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Spddata extends Model
{
    public $timestamps = false;

    protected $fillable = ['Username', 'Time', 'Difficulty'];

    public function verifications(): HasMany
    {
        return $this->hasMany(RunVerification::class);
    }
}
