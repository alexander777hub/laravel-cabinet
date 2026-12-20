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

    public static function current(Order $order, string $owner): string
    {
        $load = fn () => ['stage' => self::whereOrderId($order->id)->whereOwner($owner)->value('stage')];

        $state = config('cabinet.cache') ? Cache::remember("stage:v2:$order->id:$owner", 120, $load) : $load();

        return $state['stage'] ?? $order->initial_stage;
    }
}
