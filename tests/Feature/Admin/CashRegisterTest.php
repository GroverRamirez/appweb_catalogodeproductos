<?php

use App\Models\CashRegisterMovement;
use App\Models\CashRegisterSession;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ExchangeRate;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(ExchangeRate::class)->store(1.0);
    $this->seed(RoleSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('propietario');
});

test('a user can open a cash register session with initial amount', function () {
    $this->actingAs($this->owner)
        ->post(route('admin.cash-registers.open'), [
            'opening_amount' => 150.50,
            'opening_notes' => 'Caja iniciada con sencillo para cambio.',
        ])
        ->assertSessionHas('success');

    $session = CashRegisterSession::where('user_id', $this->owner->id)->first();
    expect($session)->not->toBeNull();
    expect((float) $session->monto_apertura)->toBe(150.50);
    expect($session->estado)->toBe(CashRegisterSession::STATUS_OPEN);
    expect($session->notas_apertura)->toBe('Caja iniciada con sencillo para cambio.');
});

test('cannot open a cash session if one is already open for the user', function () {
    CashRegisterSession::factory()->create([
        'user_id' => $this->owner->id,
        'estado' => CashRegisterSession::STATUS_OPEN,
    ]);

    $this->actingAs($this->owner)
        ->post(route('admin.cash-registers.open'), [
            'opening_amount' => 200,
        ])
        ->assertSessionHas('error');
});

test('can register income and expense movements in the open cash session', function () {
    $session = CashRegisterSession::factory()->create([
        'user_id' => $this->owner->id,
        'monto_apertura' => 100,
        'estado' => CashRegisterSession::STATUS_OPEN,
    ]);

    // Ingreso
    $this->actingAs($this->owner)
        ->post(route('admin.cash-registers.movement'), [
            'type' => 'ingreso',
            'amount' => 50,
            'payment_method' => 'efectivo',
            'concept' => 'Cambio extra traído de administración',
        ])
        ->assertSessionHas('success');

    // Egreso
    $this->actingAs($this->owner)
        ->post(route('admin.cash-registers.movement'), [
            'type' => 'egreso',
            'amount' => 25,
            'payment_method' => 'efectivo',
            'concept' => 'Compra de cinta de embalaje',
            'receipt_number' => 'FAC-9921',
        ])
        ->assertSessionHas('success');

    expect($session->movements)->toHaveCount(2);
    expect($session->movements->where('tipo', 'ingreso')->sum('monto'))->toBe(50.0);
    expect($session->movements->where('tipo', 'egreso')->sum('monto'))->toBe(25.0);
});

test('a sale made in pos automatically associates the open cash register session', function () {
    $session = CashRegisterSession::factory()->create([
        'user_id' => $this->owner->id,
        'monto_apertura' => 100,
        'estado' => CashRegisterSession::STATUS_OPEN,
    ]);

    $product = Product::factory()->create(['stock' => 5, 'precio' => 80]);

    $this->actingAs($this->owner)
        ->post(route('admin.sales.store'), [
            'customer_name' => 'Carlos Cliente',
            'payment_method' => 'efectivo',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 80],
            ],
        ])
        ->assertSessionHas('success');

    $sale = Sale::latest('id')->first();
    expect($sale->caja_sesion_id)->toBe($session->id);

    $summary = $session->calculateLiveSummary();
    expect($summary['sales_cash'])->toBe(80.0);
    expect($summary['expected_cash'])->toBe(180.0); // 100 apertura + 80 venta
});

test('closing a cash session calculates counted amounts, expected amounts, and differences', function () {
    $session = CashRegisterSession::factory()->create([
        'user_id' => $this->owner->id,
        'monto_apertura' => 100,
        'estado' => CashRegisterSession::STATUS_OPEN,
    ]);

    CashRegisterMovement::factory()->create([
        'caja_sesion_id' => $session->id,
        'user_id' => $this->owner->id,
        'tipo' => 'ingreso',
        'monto' => 30,
        'metodo_pago' => 'efectivo',
    ]);

    // Esperado en efectivo: 100 + 30 = 130
    // Supongamos que el cajero cuenta 135 (sobrante de 5)
    $this->actingAs($this->owner)
        ->post(route('admin.cash-registers.close', $session), [
            'closing_cash_amount' => 135,
            'closing_qr_amount' => 0,
            'closing_transfer_amount' => 0,
            'closing_notes' => 'Sobrante de 5 Bs por cambio no retirado por cliente.',
        ])
        ->assertRedirect(route('admin.cash-registers.show', $session));

    $session->refresh();
    expect($session->estado)->toBe(CashRegisterSession::STATUS_CLOSED);
    expect($session->cerrado_por)->toBe($this->owner->id);
    expect((float) $session->total_esperado_efectivo)->toBe(130.0);
    expect((float) $session->monto_cierre_efectivo)->toBe(135.0);
    expect((float) $session->diferencia_efectivo)->toBe(5.0);
    expect((float) $session->diferencia_total)->toBe(5.0);
});
