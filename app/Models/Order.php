<?php

namespace App\Models;

use App\Observers\CabinetObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(CabinetObserver::class)]
class Order extends Model
{
    protected $guarded = [];

    public function items()
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    protected $casts = ['details' => 'array'];
}
