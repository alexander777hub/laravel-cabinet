<?php

namespace App\Jobs;

use App\Models\DemoState;
use App\Models\Operation;
use App\Models\Order;
use App\Models\User;
use App\Offer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class ChangeOrderStatusJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [2, 5];

    public function __construct(public string $id) {}

    public function handle(): void
    {
        $query = Operation::whereKey($this->id)->where('action', 'status');
        (clone $query)->where('status', 'pending')->update(['status' => 'processing']);
        DB::transaction(function () use ($query) {
            $op = $query->lockForUpdate()->firstOrFail();
            if ($op->status !== 'processing') {
                return;
            }
            $order = Order::findOrFail($op->order_id);
            Gate::forUser(User::findOrFail($op->user_id))->authorize('changeStatus', $order);
            $state = DemoState::where($op->only('order_id', 'owner'))->lockForUpdate()->firstOrFail();
            // An older retry must never overwrite a newer choice from another tab.
            if ($state->revision !== $op->payload['revision']) {
                $op->update(['status' => 'conflict']);

                return;
            }
            if (Offer::requiresCompleteOffer($op->payload['stage']) && ! $order->hasCompleteOffer($op->owner)) {
                $op->update(['status' => 'blocked']);

                return;
            }
            $state->update(['stage' => $op->payload['stage']]);
            $op->update(['status' => 'completed']);
        });
        Log::info('ChangeOrderStatusJob', Operation::findOrFail($this->id)->only('id', 'status', 'payload'));
    }

    public function failed(?\Throwable $e): void
    {
        Operation::whereKey($this->id)->whereIn('status', ['pending', 'processing'])->update(['status' => 'failed']);
    }
}
