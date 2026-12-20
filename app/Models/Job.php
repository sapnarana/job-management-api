<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\JobApplication;

#[Fillable([
    'title',
    'company_name',
    'location',
    'description',
    'employment_type',
    'salary_min',
    'salary_max',
    'status',
    'user_id',
])]
class Job extends Model
{
    use HasFactory;
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function applications(): HasMany
{
    return $this->hasMany(JobApplication::class);
}
}