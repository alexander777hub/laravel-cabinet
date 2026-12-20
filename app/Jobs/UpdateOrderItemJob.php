<?php

namespace App\Jobs;

use App\Models\DemoState;
use App\Models\ItemOverride;
use App\Models\Operation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Offer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateOrderItemJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [2, 5];

    public function __construct(public string $id) {}

    public function handle(): void
    {
        Operation::whereKey($this->id)->where('action', 'item.update')->where('status', 'pending')->update(['status' => 'processing']);
        DB::transaction(function () {
            $op = Operation::where('action', 'item.update')->lockForUpdate()->findOrFail($this->id);
            if ($op->status !== 'processing') {
                return;
            }
            $order = Order::findOrFail($op->order_id);
            Gate::forUser(User::findOrFail($op->user_id))->authorize('editItem', $order);
            $stateScope = $op->only('order_id', 'owner');
            DemoState::firstOrCreate($stateScope, ['stage' => $order->initial_stage]);
            $state = DemoState::where($stateScope)->lockForUpdate()->firstOrFail();
            if ($op->payload['status'] === 'pending' && Offer::requiresCompleteOffer($state->stage)
                && $order->hasCompleteOffer($op->owner)) {
                $op->update(['status' => 'blocked']);

                return;
            }
            $item = $order->items()->findOrFail($op->payload['item']);
            $scope = ['owner' => $op->owner, 'order_item_id' => $item->id];
            ItemOverride::firstOrCreate($scope, $item->only(array_values(OrderItem::FIELDS)));
            $change = ItemOverride::where($scope)->lockForUpdate()->firstOrFail();
            if ($change->version !== (int) $op->payload['version']) {
                $op->update(['status' => 'conflict']);

                return;
            }
            $change->update(OrderItem::columns($op->payload) + ['version' => $change->version + 1]);
            $op->update(['status' => 'completed']);
        });
    }

    public function failed(?\Throwable $e): void
    {
        Operation::whereKey($this->id)->whereIn('status', ['pending', 'processing'])->update(['status' => 'failed']);
    }
}
