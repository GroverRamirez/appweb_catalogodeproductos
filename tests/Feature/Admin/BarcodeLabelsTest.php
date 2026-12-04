<?php

use App\Models\Product;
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

test('guest cannot access barcode labels page', function () {
    $this->get(route('admin.products.labels'))
        ->assertRedirect(route('login'));
});

test('owner can access barcode labels page and sees products', function () {
    $prodA = Product::factory()->create([
        'nombre' => 'Cámara IP Hikvision',
        'codigo' => 'CAM-001',
        'precio' => 250.00,
    ]);

    $prodB = Product::factory()->create([
        'nombre' => 'Router TP-Link Archer',
        'codigo' => 'ROUT-55',
        'precio' => 310.00,
    ]);

    $this->actingAs($this->owner)
        ->get(route('admin.products.labels'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/Labels')
            ->has('products', 2)
            ->where('selectedProductId', null)
        );
});

test('labels page receives selectedProductId when query param is provided', function () {
    $product = Product::factory()->create([
        'codigo' => 'BAR-999',
    ]);

    $this->actingAs($this->owner)
        ->get(route('admin.products.labels', ['product_id' => $product->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/Labels')
            ->where('selectedProductId', $product->id)
        );
});
