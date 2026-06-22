<?php

namespace Arpit\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;

class UserDiscount extends Model
{
    protected $fillable = [
        'user_id',
        'discount_id',
        'usage_count',
        'is_revoked',
    ];

    protected $casts = [
        'is_revoked' => 'boolean',
    ];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }
}