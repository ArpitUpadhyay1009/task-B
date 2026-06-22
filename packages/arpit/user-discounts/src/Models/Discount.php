<?php

namespace Arpit\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Discount extends Model
{
    protected $fillable = [
        'name',
        'code',
        'percentage',
        'is_active',
        'max_usage_per_user',
        'expires_at',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'expires_at' => 'datetime',
        'percentage' => 'decimal:2',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
                     ->where(function ($q) {
                         $q->whereNull('expires_at')
                           ->orWhere('expires_at', '>', now());
                     });
    }

    public function userDiscounts()
    {
        return $this->hasMany(UserDiscount::class);
    }

    public function audits()
    {
        return $this->hasMany(DiscountAudit::class);
    }
}