<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateItemRequest;
use App\Jobs\UpdateOrderItemJob;
use App\Models\DemoState;
use App\Models\ItemOverride;
use App\Models\Operation;
use App\Offer;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class OfferController
{
    private function read(Request $request): array
    {
        $order = $request->attributes->get('order');
        $owner = session('owner');
        $scenario = $request->query('scenario');
        if (! is_string($scenario) || ! isset(Offer::STAGES[$scenario])) {
            $scenario = DemoState::current($order->id, $owner);
        }
        $load = fn () => $order->items()->get();
        $items = config('cabinet.cache') ? Cache::remember("items:$order->id", 300, $load) : $load();
        $changes = ItemOverride::whereOwner($owner)->whereIn('order_item_id', $items->modelKeys())->get()->keyBy('order_item_id');
        $data = $order->details;
        $data['items'] = $items->map(fn ($item) => $item->positionData($changes->get($item->id)))->all();
        $changed = collect($data['items'])->contains(fn ($row) => $row['editable'] !== $row['original']);

        $offer = Offer::make($data, $scenario);
        $scenario = array_keys(Offer::STAGES)[$offer['step']];

        $employee = $request->session()->get('mode') === 'employee';
        if (! $employee) {
            foreach ($offer['items'] as &$row) {
                unset($row['original'], $row['editable'], $row['version']);
            }
            unset($row);
        }

        return $offer + compact('scenario', 'changed', 'employee') + ['stages' => Offer::STAGES];
    }

    public function index(Request $request)
    {
        return view('cabinet', $this->read($request));
    }

    public function product(Request $request, int $position)
    {
        $offer = $this->read($request);
        $item = collect($offer['items'])->firstWhere('id', $position);
        abort_unless($item, 404);
        if ($request->expectsJson()) {
            return response()->json($item);
        }

        return view('product', compact('item') + $offer);
    }

    public function update(UpdateItemRequest $request, int $position)
    {
        $order = $request->attributes->get('order');
        $item = $order->items()->wherePosition($position)->firstOrFail();
        $payload = ['item' => $item->id] + $request->safe()->except('key');
        $op = Operation::firstOrCreate(['id' => $request->validated('key')], [
            'user_id' => $request->user()->id, 'owner' => session('owner'), 'order_id' => $order->id,
            'action' => 'item.update', 'payload' => $payload,
        ]);
        Gate::authorize('view', $op);
        abort_unless($op->action === 'item.update' && $op->payload == $payload, 409);
        if ($op->wasRecentlyCreated || $op->status === 'pending') {
            UpdateOrderItemJob::dispatch($op->id)->afterCommit();
        }

        return response()->json(['id' => $op->id], 202);
    }

    public function invoice(Request $request)
    {
        $offer = $this->read($request);
        abort_unless($offer['matched'], 404);
        $preview = $request->boolean('preview');
        if (! $offer['changed']) {
            return $preview ? response()->file(base_path('invoice-demo.pdf')) : response()->download(base_path('invoice-demo.pdf'), 'DEMO-853933.pdf');
        }
        $pdf = new Dompdf;
        $pdf->loadHtml(view('invoice', $offer)->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => ($preview ? 'inline' : 'attachment').'; filename="DEMO-853933.pdf"']);
    }
}
