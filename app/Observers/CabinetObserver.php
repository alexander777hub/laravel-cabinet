<?php

namespace App\Observers;

use App\Models\DemoState;
use App\Models\Note;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Cache;

class CabinetObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(Order|Note|DemoState|OrderItem $model): void
    {
        if ($model instanceof OrderItem) {
            Cache::forget("items:$model->order_id");

            return;
        }
        if ($model instanceof DemoState) {
            Cache::forget("stage:v2:$model->order_id:$model->owner");

            return;
        }
        Cache::forget($model instanceof Order ? "order:id:$model->id" : "notes:$model->order_id:$model->owner");
    }

    public function deleted(Order|Note|DemoState|OrderItem $model): void
    {
        $this->saved($model);
    }
}
