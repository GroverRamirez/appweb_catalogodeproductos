<?php

use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\ExchangeRate;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

beforeEach(function () {
    app(ExchangeRate::class)->store(1.0);
});

uses(RefreshDatabase::class);

test('cart suggestions endpoint returns active in-stock products excluding current items', function () {
    $p1 = Product::factory()->create(['activo' => true, 'stock' => 5]);
    $p2 = Product::factory()->create(['activo' => true, 'stock' => 5]);
    $p3 = Product::factory()->create(['activo' => true, 'stock' => 0]); // out of stock
    $p4 = Product::factory()->create(['activo' => false, 'stock' => 5]); // inactive

    $response = $this->getJson(route('catalog.cart-suggestions', ['exclude_ids' => $p1->id]));

    $response->assertOk()
        ->assertJsonStructure(['products']);

    $returnedIds = collect($response->json('products'))->pluck('id')->all();

    expect($returnedIds)->toContain($p2->id);
    expect($returnedIds)->not->toContain($p1->id); // excluded
    expect($returnedIds)->not->toContain($p3->id); // no stock
    expect($returnedIds)->not->toContain($p4->id); // inactive
});

test('guests cannot submit product reviews', function () {
    $product = Product::factory()->create(['activo' => true]);

    $response = $this->post(route('catalog.reviews.store', $product), [
        'rating' => 5,
        'comment' => 'Excelente producto',
    ]);

    $response->assertRedirect(route('login'));
    expect(ProductReview::count())->toBe(0);
});

test('authenticated user can submit a product review', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $product = Product::factory()->create(['activo' => true]);

    $response = $this->actingAs($user)->post(route('catalog.reviews.store', $product), [
        'rating' => 5,
        'comment' => 'Totalmente recomendado, llegó rápido.',
    ]);

    $response->assertRedirect();
    $review = ProductReview::first();

    expect($review)->not->toBeNull();
    expect($review->product_id)->toBe($product->id);
    expect($review->user_id)->toBe($user->id);
    expect($review->rating)->toBe(5);
    expect($review->comment)->toBe('Totalmente recomendado, llegó rápido.');
    expect($review->is_approved)->toBeTrue();
});

test('review requires a rating between 1 and 5', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $product = Product::factory()->create(['activo' => true]);

    $responseZero = $this->actingAs($user)->post(route('catalog.reviews.store', $product), [
        'rating' => 0,
    ]);
    $responseZero->assertSessionHasErrors(['rating']);

    $responseSix = $this->actingAs($user)->post(route('catalog.reviews.store', $product), [
        'rating' => 6,
    ]);
    $responseSix->assertSessionHasErrors(['rating']);
});

test('submitting another review updates the existing review for the user', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $product = Product::factory()->create(['activo' => true]);

    $this->actingAs($user)->post(route('catalog.reviews.store', $product), [
        'rating' => 4,
        'comment' => 'Bueno',
    ]);

    expect(ProductReview::count())->toBe(1);

    // Update
    $this->actingAs($user)->post(route('catalog.reviews.store', $product), [
        'rating' => 5,
        'comment' => 'Excelente después de usarlo más tiempo',
    ]);

    expect(ProductReview::count())->toBe(1);
    $review = ProductReview::first();
    expect($review->rating)->toBe(5);
    expect($review->comment)->toBe('Excelente después de usarlo más tiempo');
});

test('product average rating and reviews count calculate accurately', function () {
    $this->seed(RoleSeeder::class);
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $product = Product::factory()->create(['activo' => true]);

    ProductReview::create([
        'producto_id' => $product->id,
        'usuario_id' => $user1->id,
        'calificacion' => 5,
        'comentario' => '5 estrellas',
        'es_aprobado' => true,
    ]);

    ProductReview::create([
        'producto_id' => $product->id,
        'usuario_id' => $user2->id,
        'calificacion' => 4,
        'comentario' => '4 estrellas',
        'es_aprobado' => true,
    ]);

    $product->refresh();

    expect($product->reviewsCount())->toBe(2);
    expect($product->averageRating())->toBe(4.5);
});
