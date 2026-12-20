<?php

namespace App\Models;

use App\Observers\CabinetObserver;
use App\Offer;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[ObservedBy(CabinetObserver::class)]
class Order extends Model
{
    protected $guarded = [];

    public function items()
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    public function offerItems(string $owner, bool $cached = false): array
    {
        $load = fn () => $this->items()->get();
        $items = $cached && config('cabinet.cache') ? Cache::remember("items:$this->id", 300, $load) : $load();
        $changes = ItemOverride::whereOwner($owner)->whereIn('order_item_id', $items->modelKeys())->get()->keyBy('order_item_id');

        return $items->map(fn ($item) => $item->positionData($changes->get($item->id)))->all();
    }

    public function hasCompleteOffer(string $owner): bool
    {
        return Offer::isComplete($this->offerItems($owner));
    }

    protected $casts = ['details' => 'array'];
}
