<?php

namespace App\Models;

use App\Observers\CabinetObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(CabinetObserver::class)]
class OrderItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public const FIELDS = [
        'clientName' => 'client_name', 'supplierName' => 'supplier_name', 'supplierSku' => 'supplier_sku',
        'quantity' => 'quantity', 'unit' => 'unit', 'unitPriceKopecks' => 'price_kopecks',
        'shippingEta' => 'shipping_eta', 'status' => 'status',
    ];

    public static function columns(array $row): array
    {
        $result = [];
        foreach (self::FIELDS as $name => $column) {
            $result[$column] = $row[$name] ?? null;
        }

        return $result;
    }

    public function positionData(?ItemOverride $override): array
    {
        $current = $original = [];
        foreach (self::FIELDS as $name => $column) {
            $current[$name] = ($override ?? $this)->$column;
            $original[$name] = $this->$column;
        }

        return $current + ['id' => $this->position, 'original' => $original, 'editable' => $current, 'version' => $override?->version ?? 0];
    }
}
