<?php

namespace App\Jobs;

use App\Models\Operation;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class WriteOrder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [2, 5];

    public function __construct(public string $id) {}

    public function handle(): void
    {
        Operation::whereKey($this->id)->where('status', 'pending')->update(['status' => 'processing']);
        DB::transaction(function () {
            $op = Operation::lockForUpdate()->findOrFail($this->id);
            if ($op->status !== 'processing') {
                return;
            }
            $gate = Gate::forUser(User::findOrFail($op->user_id));
            $data = $op->payload;
            $action = match ($op->action) {
                'order.create' => 'create','order.update' => 'update','order.delete' => 'delete'
            };
            if ($action === 'create') {
                $gate->authorize('create', Order::class);
                $order = Order::create(['number' => $op->number, 'user_id' => $op->user_id, 'owner' => $op->owner, 'details' => $data]);
                $op->order_id = $order->id;
            } else {
                $order = Order::whereNumber($op->number)->lockForUpdate()->first();
                if (! $order || $order->version !== (int) $data['version']) {
                    $op->update(['status' => 'conflict', 'payload' => []]);

                    return;
                }
                $gate->authorize($action, [$order, $op->owner]);
                if ($action === 'delete') {
                    Operation::whereOrderId($order->id)->update(['order_id' => null]);
                    $order->delete();
                } else {
                    unset($data['version']);
                    $order->update(['details' => $data, 'version' => $order->version + 1]);
                }
            }
            $op->update(['status' => 'completed', 'payload' => []]);
        });
        Log::info('WriteOrder', Operation::findOrFail($this->id)->only('id', 'number', 'action', 'status'));
    }

    public function failed(?\Throwable $e): void
    {
        Operation::whereKey($this->id)->whereIn('status', ['pending', 'processing'])->update(['status' => 'failed']);
    }
}
