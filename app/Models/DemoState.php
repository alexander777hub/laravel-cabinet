<?php

namespace App\Models;

use App\Observers\CabinetObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[ObservedBy(CabinetObserver::class)]
class DemoState extends Model
{
    protected $guarded = [];

    public static function current(int $orderId, string $owner): string
    {
        $load = fn () => self::whereOrderId($orderId)->whereOwner($owner)->value('stage') ?? 'processing';

        return config('cabinet.cache') ? Cache::remember("stage:$orderId:$owner", 120, $load) : $load();
    }
}
