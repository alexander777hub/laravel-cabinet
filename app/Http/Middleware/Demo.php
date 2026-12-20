<?php

namespace App\Http\Middleware;

use App\Models\Order;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class Demo
{
    public function handle($request, Closure $next)
    {
        if (! Auth::check()) {
            Auth::setUser(User::whereEmail('buyer@example.com')->firstOrFail());
        }
        if (! session()->has('owner')) {
            session(['owner' => (string) Str::uuid()]);
        }
        $id = Order::whereUserId(Auth::id())->where('is_demo', true)->orderBy('id')->value('id');
        abort_if($id === null, 403);
        $load = fn () => Order::findOrFail($id);
        $order = config('cabinet.cache') ? Cache::remember("order:id:$id", 300, $load) : $load();
        Gate::authorize('view', $order);
        $request->attributes->set('order', $order);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
