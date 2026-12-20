<?php

namespace App\Observers;

use App\Models\Note;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Cache;

class CabinetObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(Order|Note $model): void
    {
        if ($model instanceof Order && $model->owner) {
            Cache::forget("orders:$model->user_id:$model->owner");
        }
        Cache::forget($model instanceof Order ? "order:$model->number" : "notes:$model->order_id:$model->owner");
    }

    public function deleted(Order|Note $model): void
    {
        $this->saved($model);
    }
}
