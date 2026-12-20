<?php

namespace Tests\Feature;

use App\Jobs\WriteOrder;
use App\Models\Order;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
        $this->artisan('migrate');
        $this->withoutVite()->seed();
    }

    public function test_order_permissions_and_validation(): void
    {
        $this->deleteJson('/orders/853933')->assertForbidden();
        $this->patchJson('/orders/853933')->assertForbidden();
        $this->postJson('/orders', [])->assertUnprocessable();
        $this->postJson('/orders', ['key' => Str::uuid()->toString(), 'title' => 'Тест', 'items' => [['quantity' => 0]]])->assertJsonValidationErrors(['items.0.quantity', 'items.0.clientName']);
        $order = Order::create(['user_id' => Order::first()->user_id, 'owner' => (string) Str::uuid(), 'number' => 'Z-PRIVATE', 'details' => []]);
        $this->get('/orders/Z-PRIVATE')->assertNotFound();
        $this->patchJson('/orders/Z-PRIVATE')->assertForbidden();
        $this->deleteJson('/orders/Z-PRIVATE')->assertForbidden();
    }

    public function test_queued_order_lifecycle(): void
    {
        $this->getJson('/orders')->assertExactJson([]);
        $key = (string) Str::uuid();
        $data = ['title' => 'Склад', 'items' => [['clientName' => 'Муфта', 'quantity' => 2, 'unit' => 'шт.']]];
        $result = $this->postJson('/orders', $data + ['key' => $key])->assertAccepted();
        $number = $result->json('number');
        $this->postJson('/orders', $data + ['key' => $key])->assertAccepted();
        (new WriteOrder($key))->handle();
        $this->getJson('/orders')->assertJsonCount(1)->assertJsonPath('0.number', $number);
        $data['title'] = 'Новое';
        $data['version'] = 1;
        $this->patchJson("/orders/$number", $data + ['key' => (string) Str::uuid()])->assertAccepted();
        $this->getJson('/orders')->assertJsonPath('0.details.title', 'Новое');
        $id = (string) Str::uuid();
        $this->deleteJson("/orders/$number", ['key' => $id, 'version' => 1])->assertAccepted();
        $this->getJson("/operations/$id")->assertJsonPath('status', 'conflict');
        $this->deleteJson("/orders/$number", ['key' => (string) Str::uuid(), 'version' => 2])->assertAccepted();
        $this->getJson('/orders')->assertExactJson([]);
        $this->assertDatabaseCount('orders', 1);
    }
}
