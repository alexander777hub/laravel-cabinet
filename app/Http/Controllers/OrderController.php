<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Jobs\WriteOrder;
use App\Models\Operation;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class OrderController
{
    public function index(Request $request)
    {
        $owner = session('owner');
        $user = $request->user()->id;
        $load = fn () => Order::whereUserId($user)->whereOwner($owner)->latest('id')->get(['number', 'version', 'details', 'created_at']);
        $orders = config('cabinet.cache') ? Cache::remember("orders:$user:$owner", 120, $load) : $load();
        $number = $request->route('number');
        if ($number === '853933') {
            return redirect('/');
        }
        $current = $number ? $orders->firstWhere('number', $number) : null;
        abort_if($number !== null && ! $current, 404);
        if ($request->expectsJson()) {
            return response()->json($current ?? $orders);
        }

        return view('orders', ['orders' => $orders, 'number' => $number, 'payer' => $request->attributes->get('order')->details['payer']]);
    }

    public function write(OrderRequest $request, ?Order $order = null)
    {
        $op = Operation::firstOrCreate(['id' => $request->validated('key')], [
            'user_id' => $request->user()->id, 'owner' => session('owner'),
            'action' => 'order.'.$request->action(),
            'number' => $order?->number ?? 'Z-'.strtoupper(Str::random(9)),
            'payload' => $request->safe()->except('key'),
        ]);
        Gate::authorize('view', $op);
        abort_unless($op->action === 'order.'.$request->action() && (! $order || $order->number === $op->number), 409);
        if ($op->wasRecentlyCreated || $op->status === 'pending') {
            WriteOrder::dispatch($op->id)->afterCommit();
        }

        return response()->json(['id' => $op->id, 'number' => $op->number], 202);
    }
}
