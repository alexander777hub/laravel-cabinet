<?php

namespace App\Models;

use App\Observers\CabinetObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(CabinetObserver::class)]
class Note extends Model
{
    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';
}
