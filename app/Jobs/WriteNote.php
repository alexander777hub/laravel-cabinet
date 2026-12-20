<?php

namespace App\Jobs;

use App\Models\Note;
use App\Models\Operation;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WriteNote implements ShouldQueue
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
            Gate::forUser(User::findOrFail($op->user_id))->authorize('annotate', Order::findOrFail($op->order_id));
            $scope = $op->only('owner', 'order_id');
            $data = $op->payload;
            if ($op->action === 'create') {
                Note::create($scope + ['id' => $op->id, 'body' => $data['body']]);
            } else {
                $note = Note::where($scope)->lockForUpdate()->find($data['id']);
                if (! $note || $note->version !== (int) $data['version']) {
                    $op->update(['status' => 'conflict', 'payload' => []]);

                    return;
                }
                if ($op->action === 'delete') {
                    $note->delete();
                } else {
                    $note->update(['body' => $data['body'], 'version' => $note->version + 1]);
                }
            }
            $op->update(['status' => 'completed', 'payload' => []]);
        });
    }

    public function failed(?\Throwable $e): void
    {
        Operation::whereKey($this->id)->whereIn('status', ['pending', 'processing'])->update(['status' => 'failed']);
    }
}
