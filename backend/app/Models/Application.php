<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    public const STATUSES = [
        'wishlist',
        'applied',
        'interview',
        'offer',
        'rejected',
    ];

    protected $fillable = [
        'company_id',
        'posisi',
        'status',
        'sumber',
        'tanggal_apply',
        'catatan',
    ];

    protected $attributes = [
        'status' => 'wishlist',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_apply' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            Tag::class,
            'application_tags'
        );
    }
}
