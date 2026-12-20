<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeStatusRequest;
use App\Jobs\ChangeOrderStatusJob;
use App\Models\DemoState;
use App\Models\Operation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StatusController
{
    public function __invoke(ChangeStatusRequest $request, string $number)
    {
        $order = $request->attributes->get('order');
        abort_unless($order->number === $number, 404);
        $scope = ['owner' => session('owner'), 'order_id' => $order->id];
        $op = DB::transaction(function () use ($request, $scope, $order) {
            DemoState::firstOrCreate($scope, ['stage' => $order->initial_stage]);
            $state = DemoState::where($scope)->lockForUpdate()->firstOrFail();
            $op = Operation::firstOrCreate(['id' => $request->validated('key')], $scope + [
                'action' => 'status', 'user_id' => $request->user()->id,
                'payload' => ['revision' => $state->revision + 1, 'stage' => $request->validated('stage')],
            ]);
            Gate::authorize('view', $op);
            abort_unless($op->action === 'status' && $op->payload['stage'] === $request->validated('stage'), 409);
            if ($op->wasRecentlyCreated) {
                $state->update(['revision' => $op->payload['revision']]);
            }
            if ($op->wasRecentlyCreated || $op->status === 'pending') {
                ChangeOrderStatusJob::dispatch($op->id)->afterCommit();
            }

            return $op;
        });

        return response()->json(['id' => $op->id], 202);
    }
}
