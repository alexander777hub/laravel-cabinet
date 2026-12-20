<?php

namespace App\Models;

use App\Observers\CabinetObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(CabinetObserver::class)]
class Order extends Model
{
    protected $guarded = [];

    protected $casts = ['details' => 'array'];
}
