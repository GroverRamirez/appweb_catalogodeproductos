<?php

use App\Models\Inquiry;
use App\Models\Product;
use App\Services\ExchangeRate;
use Illuminate\Foundation\Testing\RefreshDatabase;

beforeEach(function () {
    app(ExchangeRate::class)->store(1.0);
});

uses(RefreshDatabase::class);

test('checkout with pickup saves delivery_type pickup and 0 shipping cost', function () {
    $product = Product::factory()->create([
        'activo' => true,
        'precio' => 100.00,
        'stock' => 10,
    ]);

    $response = $this->post(route('public.checkout'), [
        'customer_name' => 'Mario Pinto',
        'customer_phone' => '71234567',
        'customer_email' => 'mario@example.com',
        'delivery_type' => 'pickup',
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect();
    $inquiry = Inquiry::latest('id')->first();

    expect($inquiry)->not->toBeNull();
    expect($inquiry->delivery_type)->toBe('pickup');
    expect((float) $inquiry->shipping_cost)->toBe(0.0);
    expect((float) $inquiry->total_estimated)->toBe(100.0);
});

test('checkout with shipping calculates 25 Bs shipping cost when total is under 300 Bs', function () {
    $product = Product::factory()->create([
        'activo' => true,
        'precio' => 100.00,
        'stock' => 10,
    ]);

    $response = $this->post(route('public.checkout'), [
        'customer_name' => 'Mario Pinto',
        'customer_phone' => '71234567',
        'customer_email' => 'mario@example.com',
        'delivery_type' => 'shipping',
        'shipping_city' => 'Santa Cruz',
        'shipping_address' => 'Av. San Martín #456',
        'shipping_reference' => 'Frente al supermercado',
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect();
    $inquiry = Inquiry::latest('id')->first();

    expect($inquiry)->not->toBeNull();
    expect($inquiry->delivery_type)->toBe('shipping');
    expect((float) $inquiry->shipping_cost)->toBe(25.0);
    expect($inquiry->shipping_city)->toBe('Santa Cruz');
    expect($inquiry->shipping_address)->toBe('Av. San Martín #456');
    expect($inquiry->shipping_reference)->toBe('Frente al supermercado');
    expect((float) $inquiry->total_estimated)->toBe(125.0);
});

test('checkout with shipping gives free shipping when subtotal is 300 Bs or more', function () {
    $product = Product::factory()->create([
        'activo' => true,
        'precio' => 350.00,
        'stock' => 10,
    ]);

    $response = $this->post(route('public.checkout'), [
        'customer_name' => 'Laura Vega',
        'customer_phone' => '78901234',
        'delivery_type' => 'shipping',
        'shipping_city' => 'La Paz',
        'shipping_address' => 'Calle 21 Calacoto #12',
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect();
    $inquiry = Inquiry::latest('id')->first();

    expect($inquiry)->not->toBeNull();
    expect($inquiry->delivery_type)->toBe('shipping');
    expect((float) $inquiry->shipping_cost)->toBe(0.0);
    expect((float) $inquiry->total_estimated)->toBe(350.0);
});

test('checkout requires shipping address when delivery_type is shipping', function () {
    $product = Product::factory()->create([
        'activo' => true,
        'precio' => 100.00,
        'stock' => 10,
    ]);

    $response = $this->post(route('public.checkout'), [
        'customer_name' => 'Mario Pinto',
        'customer_phone' => '71234567',
        'delivery_type' => 'shipping',
        'shipping_city' => 'Cochabamba',
        // shipping_address omitted
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
    ]);

    $response->assertSessionHasErrors(['shipping_address']);
});
