<?php

namespace Tests\Feature;

use App\Jobs\ChangeOrderStatusJob;
use App\Jobs\UpdateOrderItemJob;
use App\Models\ItemOverride;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderItemsTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite()->seed();
        $this->withSession(['mode' => 'employee']);
    }

    public function test_seed_matches_all_source_rows(): void
    {
        $this->seed();
        $this->assertDatabaseCount('order_items', 10);
        $order = Order::firstOrFail();
        foreach ($order->details['items'] as $row) {
            $item = $order->items()->wherePosition($row['id'])->firstOrFail();
            $this->assertSame(OrderItem::columns($row), $item->only(array_values(OrderItem::FIELDS)));
            $this->assertSame($row['lineTotalKopecks'], $item->line_total_kopecks);
        }
        $this->get('/products/10')->assertOk()->assertSee('Тройник DN160/110');
        $this->get('/products/11')->assertNotFound();
    }

    public function test_async_item_change_and_session_isolation(): void
    {
        Queue::fake();
        $id = (string) Str::uuid();
        $data = ['key' => $id, 'version' => 0, 'clientName' => 'Отвод', 'quantity' => 5, 'unit' => 'шт.', 'status' => 'matched', 'supplierName' => 'ПВХ', 'supplierSku' => 'SKU-10', 'unitPriceKopecks' => 12345, 'shippingEta' => '3 дня'];
        $this->patchJson('/products/10', $data)->assertAccepted();
        Queue::assertPushed(UpdateOrderItemJob::class);
        $this->get('/')->assertSee('131 786 ₽');
        $job = new UpdateOrderItemJob($id);
        $job->handle();
        $job->handle();
        $this->get('/')->assertSee('132 403,25 ₽')->assertSee('Подобрано 10 из 10');
        $this->assertSame(61725, ItemOverride::first()->line_total_kopecks);
        $this->assertSame(1, ItemOverride::first()->version);
        $data['key'] = (string) Str::uuid();
        $this->patchJson('/products/10', $data)->assertAccepted();
        (new UpdateOrderItemJob($data['key']))->handle();
        $this->getJson('/operations/'.$data['key'])->assertJsonPath('status', 'conflict');
        $this->withSession(['owner' => (string) Str::uuid()])->get('/')->assertSee('131 786 ₽');
    }

    public function test_validation_and_pending_cleanup(): void
    {
        $data = ['key' => (string) Str::uuid(), 'version' => 0, 'clientName' => 'Труба', 'quantity' => 0, 'unit' => 'шт.', 'status' => 'matched', 'lineTotalKopecks' => 0];
        $this->patchJson('/products/1', $data)->assertJsonValidationErrors(['quantity', 'supplierName', 'unitPriceKopecks', 'lineTotalKopecks']);
        unset($data['lineTotalKopecks']);
        $data['quantity'] = 3;
        $data['status'] = 'pending';
        $data['unitPriceKopecks'] = 123;
        $this->patchJson('/products/1', $data)->assertAccepted();
        $this->assertDatabaseHas('item_overrides', ['status' => 'pending', 'price_kopecks' => null, 'line_total_kopecks' => null, 'supplier_name' => null]);
    }

    public function test_stage_commits_only_after_worker_and_ignores_out_of_order_jobs(): void
    {
        Queue::fake();
        $this->get('/')->assertSee('Подбираем товары');
        $this->seedMatchedTee();
        $first = (string) Str::uuid();
        $second = (string) Str::uuid();
        foreach ([$first => 'ready', $second => 'packing'] as $key => $stage) {
            $this->patchJson('/orders/853933/status', compact('key', 'stage'))->assertAccepted();
        }
        Queue::assertPushed(ChangeOrderStatusJob::class, 2);
        $this->get('/')->assertSee('Подбираем товары');
        (new ChangeOrderStatusJob($second))->handle();
        (new ChangeOrderStatusJob($first))->handle();
        $this->get('/')->assertSee('Собираем заказ');
        $this->getJson('/operations/'.$first)->assertJsonPath('status', 'conflict');
        $this->withSession(['owner' => (string) Str::uuid()])->get('/')->assertSee('Подбираем товары');
    }

    public function test_final_stage_rejects_pending_lines_at_submission_and_execution(): void
    {
        Queue::fake();
        foreach (['ready', 'packing', 'shipped'] as $stage) {
            $this->patchJson('/orders/853933/status', ['stage' => $stage, 'key' => (string) Str::uuid()])
                ->assertUnprocessable()->assertJsonValidationErrors('stage');
            $this->get('/?scenario='.$stage)->assertSee('Подбираем товары')->assertSee('Ожидает подбора')->assertDontSee('Ждёт оплаты');
        }
        $this->get('/products/10?scenario=ready')
            ->assertSee('Ожидает подбора')
            ->assertDontSee('Нет у поставщика')
            ->assertDontSee('Поставщик не подтвердил наличие');
        Queue::assertNotPushed(ChangeOrderStatusJob::class);

        $this->seedMatchedTee();
        $key = (string) Str::uuid();
        $this->patchJson('/orders/853933/status', ['stage' => 'ready', 'key' => $key])->assertAccepted();
        OrderItem::wherePosition(10)->firstOrFail()->update(['status' => 'pending', 'supplier_name' => null, 'price_kopecks' => null]);
        (new ChangeOrderStatusJob($key))->handle();
        $this->getJson('/operations/'.$key)->assertJsonPath('status', 'blocked');
        $this->get('/')->assertSee('Подбираем товары');

        $this->seedMatchedTee();
        $key = (string) Str::uuid();
        $this->patchJson('/orders/853933/status', ['stage' => 'ready', 'key' => $key])->assertAccepted();
        (new ChangeOrderStatusJob($key))->handle();
        $itemOperation = (string) Str::uuid();
        $this->patchJson('/products/10', [
            'key' => $itemOperation, 'version' => 0, 'status' => 'pending',
            'clientName' => 'Тройник', 'quantity' => 4, 'unit' => 'шт.',
        ])->assertAccepted();
        (new UpdateOrderItemJob($itemOperation))->handle();
        $this->getJson('/operations/'.$itemOperation)->assertJsonPath('status', 'blocked');
        $this->get('/')->assertSee('Предложение готово');
        $this->assertDatabaseCount('item_overrides', 0);
    }
}
