<?php

namespace App\Http\Controllers;

use App\Http\Requests\NoteRequest;
use App\Jobs\WriteNote;
use App\Models\Note;
use App\Models\Operation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class NoteController
{
    public function index(Request $request)
    {
        $order = $request->attributes->get('order');
        $owner = session('owner');
        $load = fn () => Note::whereOrderId($order->id)->whereOwner($owner)->latest()->get(['id', 'body', 'version']);

        return response()->json(config('cabinet.cache') ? Cache::remember("notes:$order->id:$owner", 60, $load) : $load());
    }

    public function store(NoteRequest $request)
    {
        $op = Operation::firstOrCreate(['id' => $request->validated('key')], [
            'owner' => session('owner'), 'user_id' => $request->user()->id,
            'order_id' => $request->attributes->get('order')->id,
            'action' => $request->validated('action'), 'payload' => $request->safe()->except(['key', 'action']),
        ]);
        Gate::authorize('view', $op);
        abort_unless($op->action === $request->validated('action'), 409);
        if ($op->wasRecentlyCreated || $op->status === 'pending') {
            WriteNote::dispatch($op->id)->afterCommit();
        }

        return response()->json(['id' => $op->id], 202);
    }

    public function show(Operation $operation)
    {
        Gate::authorize('view', $operation);

        return response()->json($operation->only('id', 'status', 'action'));
    }
}
