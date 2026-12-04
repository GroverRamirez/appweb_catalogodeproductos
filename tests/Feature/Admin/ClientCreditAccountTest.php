<?php

use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\ExchangeRate;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(ExchangeRate::class)->store(1.0);
    $this->seed(RoleSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('propietario');
});

test('can register a sale on credit with initial payment and due date', function () {
    $client = Client::factory()->create([
        'nombre' => 'Roberto Mendez',
        'telefono' => '71234567',
        'carnet_identidad' => '8492019',
    ]);

    $product = Product::factory()->create(['stock' => 10, 'precio' => 200]);

    $this->actingAs($this->owner)
        ->post(route('admin.sales.store'), [
            'customer_name' => $client->nombre,
            'customer_phone' => $client->telefono,
            'id_card' => $client->carnet_identidad,
            'payment_method' => 'credito',
            'initial_payment' => 50,
            'due_date' => now()->addDays(15)->format('Y-m-d'),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 200],
            ],
        ])
        ->assertSessionHas('success');

    $sale = Sale::latest('id')->first();
    expect($sale)->not->toBeNull();
    expect($sale->condicion_pago)->toBe('credito');
    expect((float) $sale->total)->toBe(200.0);
    expect((float) $sale->monto_pagado)->toBe(50.0);
    expect((float) $sale->saldo_pendiente)->toBe(150.0);
    expect($sale->estado_pago)->toBe('parcial');

    // Debe registrar el abono inicial automáticamente
    expect($sale->payments)->toHaveCount(1);
    expect((float) $sale->payments->first()->monto)->toBe(50.0);
});

test('can register an abono / partial payment to a credit sale from client show page', function () {
    $client = Client::factory()->create();
    $sale = Sale::factory()->create([
        'cliente_id' => $client->id,
        'creado_por' => $this->owner->id,
        'total' => 300,
        'condicion_pago' => 'credito',
        'monto_pagado' => 100,
        'saldo_pendiente' => 200,
        'estado_pago' => 'parcial',
        'estado' => 'confirmada',
    ]);

    // Registrar abono de 150 Bs
    $this->actingAs($this->owner)
        ->post(route('admin.clients.payments.store', $client), [
            'sale_id' => $sale->id,
            'amount' => 150,
            'payment_method' => 'efectivo',
            'receipt_number' => 'REF-001',
            'notes' => 'Primer abono en efectivo',
        ])
        ->assertSessionHas('success');

    $sale->refresh();
    expect((float) $sale->monto_pagado)->toBe(250.0);
    expect((float) $sale->saldo_pendiente)->toBe(50.0);
    expect($sale->estado_pago)->toBe('parcial');

    $payment = SalePayment::latest('id')->first();
    expect($payment)->not->toBeNull();
    expect((float) $payment->monto)->toBe(150.0);
    expect($payment->metodo_pago)->toBe('efectivo');

    // Registrar abono final de 50 Bs (cancela la deuda)
    $this->actingAs($this->owner)
        ->post(route('admin.clients.payments.store', $client), [
            'sale_id' => $sale->id,
            'amount' => 50,
            'payment_method' => 'qr',
        ])
        ->assertSessionHas('success');

    $sale->refresh();
    expect((float) $sale->monto_pagado)->toBe(300.0);
    expect((float) $sale->saldo_pendiente)->toBe(0.0);
    expect($sale->estado_pago)->toBe('pagado');
});

test('cannot register an abono exceeding the pending balance', function () {
    $client = Client::factory()->create();
    $sale = Sale::factory()->create([
        'cliente_id' => $client->id,
        'creado_por' => $this->owner->id,
        'total' => 200,
        'condicion_pago' => 'credito',
        'monto_pagado' => 150,
        'saldo_pendiente' => 50,
        'estado_pago' => 'parcial',
        'estado' => 'confirmada',
    ]);

    $this->actingAs($this->owner)
        ->post(route('admin.clients.payments.store', $client), [
            'sale_id' => $sale->id,
            'amount' => 60, // 60 > 50
            'payment_method' => 'efectivo',
        ])
        ->assertStatus(422);

    $sale->refresh();
    expect((float) $sale->saldo_pendiente)->toBe(50.0);
});

test('client show page loads pending balance, credit sales, and pending sales for modal', function () {
    $client = Client::factory()->create();
    Sale::factory()->create([
        'cliente_id' => $client->id,
        'creado_por' => $this->owner->id,
        'total' => 500,
        'condicion_pago' => 'credito',
        'monto_pagado' => 200,
        'saldo_pendiente' => 300,
        'estado_pago' => 'parcial',
        'estado' => 'confirmada',
    ]);

    $this->actingAs($this->owner)
        ->get(route('admin.clients.show', $client))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/clients/Show')
            ->where('summary.pending_balance', 300)
            ->has('pendingSales', 1)
        );
});
