<?php

namespace Tests\Unit;

use App\Offer;
use PHPUnit\Framework\TestCase;

class OfferTest extends TestCase
{
    public function test_totals_and_missing_price(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/../../order.json'), true);
        $offer = Offer::make($data, 'processing');
        $this->assertSame(13178600, $offer['total']);
        $this->assertSame(9, $offer['matched']);
        $this->assertSame($data['items'], $offer['items']);
        $this->assertNull($offer['items'][9]['lineTotalKopecks']);
        $this->assertSame('1 234,05 ₽', Offer::rub(123405));
    }

    public function test_scenarios(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/../../order.json'), true);
        $this->assertSame(0, Offer::make($data, 'received')['matched']);
        $this->assertSame('pending', Offer::make($data, 'ready')['items'][9]['status']);
        $this->assertSame(1, Offer::make($data, 'shipped')['step']);
        $data['items'][9] = array_replace($data['items'][9], [
            'status' => 'matched', 'supplierName' => 'Тройник', 'unitPriceKopecks' => 10000,
        ]);
        $this->assertSame(2, Offer::make($data, 'ready')['step']);
        $this->assertSame('Оплачен', Offer::make($data, 'packing')['payment']);
        $this->assertSame('Отгружено', Offer::make($data, 'shipped')['items'][0]['shippingEta']);
    }
}
