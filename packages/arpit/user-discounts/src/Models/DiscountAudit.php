<?php

namespace Arpit\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountAudit extends Model
{
    protected $fillable = [
        'user_id',
        'discount_id',
        'original_amount',
        'discounted_amount',
        'discount_percentage',
    ];

    protected $casts = [
        'original_amount'    => 'decimal:2',
        'discounted_amount'  => 'decimal:2',
        'discount_percentage' => 'decimal:2',
    ];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }
}