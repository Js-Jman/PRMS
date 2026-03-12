<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectResources extends Model
{
    protected $fillable = ['start_date', 'end_date', 'percent', 'project_id', 'user_id'];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'percent' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Projects::class, 'project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
