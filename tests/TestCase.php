<?php

namespace Tests;

use App\Models\OrderItem;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
    protected function seedMatchedTee(): void
    {
        OrderItem::wherePosition(10)->firstOrFail()->update([
            'status' => 'matched', 'supplier_name' => 'Тройник', 'price_kopecks' => 10000,
        ]);
    }
}
