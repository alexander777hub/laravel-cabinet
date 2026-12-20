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
        $load = fn () => Order::whereNumber('853933')->firstOrFail();
        $order = config('cabinet.cache') ? Cache::remember('order:853933', 300, $load) : $load();
        Gate::authorize('view', $order);
        $request->attributes->set('order', $order);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
