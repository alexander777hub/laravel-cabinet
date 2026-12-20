<?php

namespace App\Http\Controllers;

use App\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DemoController
{
    public function mode(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['buyer', 'employee'])],
            'position' => 'nullable|integer|min:1',
            'scenario' => ['nullable', Rule::in(array_keys(Offer::STAGES))],
        ]);
        $request->session()->put('mode', $data['mode']);
        $path = isset($data['position']) ? '/products/'.$data['position'] : '/';

        return redirect()->to($path.(isset($data['scenario']) ? '?scenario='.$data['scenario'] : ''));
    }

    public function reset(Request $request)
    {
        // Isolate even late worker deliveries from the new demonstration.
        $request->session()->put('owner', (string) Str::uuid());

        return redirect('/')->with('demo_reset', true);
    }
}
