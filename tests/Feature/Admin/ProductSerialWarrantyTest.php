<?php

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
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

test('a product can be configured to require serial and have warranty months', function () {
    $product = Product::factory()->create([
        'requiere_serie' => true,
        'meses_garantia' => 12,
    ]);

    expect($product->requiere_serie)->toBeTrue();
    expect($product->meses_garantia)->toBe(12);
});

test('a sale records serial number and snapshots product warranty months on the sale item', function () {
    $product = Product::factory()->create([
        'nombre' => 'Cámara Seguridad 4K',
        'precio' => 450.00,
        'costo' => 300.00,
        'stock' => 5,
        'requiere_serie' => true,
        'meses_garantia' => 24,
    ]);

    $this->actingAs($this->owner)
        ->post(route('admin.sales.store'), [
            'customer_name' => 'Mario Gomez',
            'payment_method' => 'efectivo',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_price' => 450.00,
                    'serial_number' => 'SN-CAM-9847291',
                ],
            ],
        ])
        ->assertSessionHas('success');

    $sale = Sale::latest('id')->first();
    expect($sale)->not->toBeNull();

    $item = $sale->items->first();
    expect($item->numero_serie)->toBe('SN-CAM-9847291');
    expect($item->meses_garantia)->toBe(24);
});

test('searching sales index by serial number finds the matching sale', function () {
    $product = Product::factory()->create(['precio' => 100]);

    $saleA = Sale::factory()->create([
        'creado_por' => $this->owner->id,
        'cliente_nombre' => 'Cliente A',
    ]);
    SaleItem::create([
        'venta_id' => $saleA->id,
        'producto_id' => $product->id,
        'producto_nombre_copia' => $product->nombre,
        'producto_codigo_copia' => $product->codigo,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'costo_unitario' => 50,
        'numero_serie' => 'SN-UNIQUE-777',
    ]);

    $saleB = Sale::factory()->create([
        'creado_por' => $this->owner->id,
        'cliente_nombre' => 'Cliente B',
    ]);
    SaleItem::create([
        'venta_id' => $saleB->id,
        'producto_id' => $product->id,
        'producto_nombre_copia' => $product->nombre,
        'producto_codigo_copia' => $product->codigo,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'costo_unitario' => 50,
        'numero_serie' => 'SN-OTHER-999',
    ]);

    $this->actingAs($this->owner)
        ->get(route('admin.sales.index', ['q' => 'UNIQUE-777']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sales/Index')
            ->has('sales.data', 1)
            ->where('sales.data.0.id', $saleA->id)
        );
});
