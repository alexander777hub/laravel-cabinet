<?php

namespace Tests\Feature;

use App\Jobs\WriteNote;
use App\Models\Note;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CabinetTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite()->seed();
    }

    public function test_public_demo_and_invoice(): void
    {
        $this->get('/')->assertOk()->assertSee('131 786 ₽')->assertSee('Ожидает подбора');
        $this->get('/?scenario=received')->assertDontSee('131 786 ₽');
        $this->get('/invoice')->assertDownload('DEMO-853933.pdf');
        $this->actingAs(User::factory()->create())->get('/invoice')->assertForbidden();
    }

    public function test_cache_invalidation_only_after_commit(): void
    {
        $this->get('/');
        $order = Order::first();
        DB::beginTransaction();
        $order->touch();
        $this->assertTrue(Cache::has('order:853933'));
        DB::rollBack();
        $this->assertTrue(Cache::has('order:853933'));
        DB::transaction(function () use ($order) {
            $order->save();
            $this->assertTrue(Cache::has('order:853933'));
        });
        $this->assertFalse(Cache::has('order:853933'));
    }

    public function test_validation_and_idempotent_writes(): void
    {
        $this->withSession(['mode' => 'employee']);
        $this->postJson('/notes', [])->assertUnprocessable();
        $id = (string) Str::uuid();
        $create = ['action' => 'create', 'body' => 'Запросить сроки', 'key' => $id];
        $this->getJson('/notes')->assertExactJson([]);
        $this->postJson('/notes', $create)->assertAccepted();
        $this->postJson('/notes', $create)->assertAccepted();
        (new WriteNote($id))->handle();
        $this->getJson('/notes')->assertJsonCount(1);
        $this->getJson("/operations/$id")->assertJsonPath('status', 'completed');
        $change = ['action' => 'update', 'version' => 1, 'body' => 'Новое', 'id' => $id];
        $this->postJson('/notes', $change + ['key' => (string) Str::uuid()])->assertAccepted();
        $this->assertSame('Новое', Note::first()->body);
        $key = (string) Str::uuid();
        $this->postJson('/notes', $change + ['key' => $key])->assertAccepted();
        $this->getJson("/operations/$key")->assertJsonPath('status', 'conflict');
        $this->postJson('/notes', ['action' => 'delete', 'version' => 2, 'id' => $id, 'key' => (string) Str::uuid()])->assertAccepted();
        $this->getJson('/notes')->assertExactJson([]);
        $this->withSession(['owner' => (string) Str::uuid()])->getJson("/operations/$id")->assertForbidden();
    }
}
