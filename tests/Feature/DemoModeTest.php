<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite()->seed();
    }

    public function test_buyer_cannot_issue_commands_or_read_employee_fields(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Сменить статус')->assertDontSee('Мои заметки');
        $this->get('/products/1')->assertOk()->assertDontSee('Сохранить изменения');
        $this->getJson('/products/1?scenario=received')->assertJsonMissingPath('editable')->assertJsonMissingPath('original')->assertJsonPath('supplierName', null);
        $this->patchJson('/products/1')->assertForbidden();
        $this->patchJson('/orders/853933/status')->assertForbidden();
        $this->postJson('/notes')->assertForbidden();
        $this->getJson('/notes')->assertForbidden();
        $this->postJson('/demo/reset')->assertForbidden();
        $this->postJson('/demo/mode', ['mode' => 'admin'])->assertUnprocessable();
        $this->assertDatabaseCount('operations', 0);
    }

    public function test_role_change_preserves_state_and_reset_is_scoped(): void
    {
        $this->post('/demo/mode', ['mode' => 'employee', 'position' => 10])->assertRedirect('/products/10');
        $this->get('/products/10')->assertSee('Сохранить изменения');
        $this->seedMatchedTee();
        $this->patchJson('/orders/853933/status', ['stage' => 'packing', 'key' => (string) Str::uuid()])->assertAccepted();
        $owner = session('owner');
        $this->post('/demo/mode', ['mode' => 'buyer']);
        $this->get('/')->assertSee('Собираем заказ')->assertDontSee('Сменить статус');
        $this->patchJson('/products/1')->assertForbidden();
        $this->post('/demo/mode', ['mode' => 'employee']);
        $this->post('/demo/reset')->assertRedirect('/');
        $this->assertNotSame($owner, session('owner'));
        $this->get('/')->assertSee('Подбираем товары')->assertSee('Сменить статус');
        $this->assertDatabaseHas('demo_states', ['owner' => $owner, 'stage' => 'packing']);
    }
}
