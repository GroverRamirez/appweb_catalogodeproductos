<?php

use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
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

test('generates quotation pdf from inquiry', function () {
    $product = Product::factory()->create([
        'nombre' => 'Switch Gigabit 16 Puertos',
        'codigo' => 'SW-16G',
        'meses_garantia' => 12,
    ]);

    $inquiry = Inquiry::create([
        'customer_name' => 'Empresa Soluciones SRL',
        'customer_phone' => '70112233',
        'customer_email' => 'compras@soluciones.com',
        'message' => 'Requerimos cotización formal para licitación.',
        'status' => 'pendiente',
        'source' => 'web',
        'total_estimated' => 1200,
    ]);

    InquiryItem::create([
        'inquiry_id' => $inquiry->id,
        'product_id' => $product->id,
        'product_name_snapshot' => $product->nombre,
        'product_code_snapshot' => $product->codigo,
        'quantity' => 2,
        'unit_price' => 600,
    ]);

    $response = $this->actingAs($this->owner)
        ->get(route('admin.inquiries.proforma', $inquiry));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->not->toBeEmpty();
});

test('generates proforma pdf from sale', function () {
    $product = Product::factory()->create([
        'nombre' => 'Cámara de Seguridad IP',
        'codigo' => 'CAM-IP-4K',
        'meses_garantia' => 24,
    ]);

    $sale = Sale::factory()->create([
        'creado_por' => $this->owner->id,
        'cliente_nombre' => 'Carlos Lopez',
        'cliente_telefono' => '72345678',
        'total' => 450,
        'subtotal' => 450,
        'descuento_monto' => 0,
    ]);

    SaleItem::create([
        'venta_id' => $sale->id,
        'producto_id' => $product->id,
        'producto_nombre_copia' => $product->nombre,
        'producto_codigo_copia' => $product->codigo,
        'cantidad' => 1,
        'precio_unitario' => 450,
        'costo_unitario' => 300,
        'meses_garantia' => 24,
    ]);

    $response = $this->actingAs($this->owner)
        ->get(route('admin.sales.proforma', $sale));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->not->toBeEmpty();
});

test('generates receipt pdf from sale', function () {
    $sale = Sale::factory()->create([
        'creado_por' => $this->owner->id,
        'cliente_nombre' => 'Ana Morales',
        'total' => 180,
    ]);

    $response = $this->actingAs($this->owner)
        ->get(route('admin.sales.pdf', $sale));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});
