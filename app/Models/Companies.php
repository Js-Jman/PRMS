<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Companies extends Model
{
    protected $fillable = ['client_name', 'address', 'company_name'];

    public function projects(): HasMany
    {
        return $this->hasMany(Projects::class);
    }
}
