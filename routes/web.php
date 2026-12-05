<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Catalog\CartValidationController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Catalog\ClientProfileController;
use App\Http\Controllers\Catalog\CustomerPortalController;
use App\Http\Controllers\Catalog\InquiryController as PublicInquiryController;
use App\Http\Controllers\Catalog\SitemapController;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\EnsureClientProfileComplete;
use App\Models\Inquiry;
use App\Support\AuthRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// === SEO ===
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// === Catálogo público ===
// El cliente con cuenta web sin CI o teléfono va primero a completarlos.
Route::middleware(EnsureClientProfileComplete::class)->group(function () {
    Route::get('/', [CatalogController::class, 'home'])->name('home');
    Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/catalogo/sugerencias', [CatalogController::class, 'suggestions'])
        ->middleware('throttle:60,1')
        ->name('catalog.suggestions');
    Route::get('/catalogo/sugerencias-carrito', [CatalogController::class, 'cartSuggestions'])
        ->middleware('throttle:60,1')
        ->name('catalog.cart-suggestions');
    Route::get('/catalogo/{slug}', [CatalogController::class, 'show'])->name('catalog.show');

    // Carrito + checkout
    Route::inertia('/carrito', 'catalog/Cart')->name('cart.index');

    // Favoritos (la lista vive en el localStorage del navegador)
    Route::inertia('/favoritos', 'catalog/Wishlist')->name('wishlist.index');
    Route::get('/carrito/gracias/{inquiry:public_token}', function (Inquiry $inquiry) {
        $inquiry->load('items:id,consulta_id,producto_nombre_copia,producto_codigo_copia,cantidad,precio_unitario');

        return inertia('catalog/CartThanks', [
            'inquiry' => [
                'id' => $inquiry->id,
                'public_token' => $inquiry->public_token,
                'status' => $inquiry->status,
                'payment_status' => $inquiry->payment_status,
                'payment_receipt_url' => $inquiry->payment_receipt_url,
                'delivery_type' => $inquiry->delivery_type,
                'shipping_cost' => $inquiry->shipping_cost,
                'shipping_city' => $inquiry->shipping_city,
                'shipping_address' => $inquiry->shipping_address,
                'shipping_reference' => $inquiry->shipping_reference,
                'total_estimated' => $inquiry->total_estimated,
                'discount_amount' => $inquiry->discount_amount,
                'coupon_code' => $inquiry->coupon_code,
                'items' => $inquiry->items,
            ],
        ]);
    })->middleware('signed')->name('cart.thanks');

    Route::post('/carrito/gracias/{inquiry:public_token}/comprobante', [PublicInquiryController::class, 'uploadReceipt'])
        ->middleware('throttle:10,1')
        ->name('public.inquiries.receipt');
});

// Páginas legales (Google las pide para publicar el inicio de sesión)
Route::inertia('/privacidad', 'catalog/Legal', ['page' => 'privacidad'])->name('legal.privacy');
Route::inertia('/terminos', 'catalog/Legal', ['page' => 'terminos'])->name('legal.terms');

// Endpoints públicos para consultas
Route::post('/consultas', [PublicInquiryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('public.inquiries.store');

Route::post('/checkout', [PublicInquiryController::class, 'checkout'])
    ->middleware('throttle:10,1')
    ->name('public.checkout');

Route::post('/cupones/validar', [PublicInquiryController::class, 'validateCoupon'])
    ->middleware('throttle:30,1')
    ->name('public.coupons.validate');

Route::post('/carrito/validar', CartValidationController::class)
    ->middleware('throttle:20,1')
    ->name('public.cart.validate');

// Multi-idioma
Route::get('/locale/{locale}', [LocaleController::class, 'set'])->name('locale.set');

// Login con Google (solo clientes; el staff siempre usa contraseña)
Route::middleware('guest')->group(function () {
    Route::get('/login/google', [GoogleAuthController::class, 'redirect'])->name('login.google');
    Route::get('/login/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('login.google.callback');
});

// Favoritos (sincronización con BD para usuarios autenticados)
Route::middleware('auth')->group(function () {
    Route::post('/favoritos/sincronizar', [CustomerPortalController::class, 'syncWishlist'])->name('customer.wishlist.sync');
    Route::post('/favoritos/toggle/{product}', [CustomerPortalController::class, 'toggleWishlist'])->name('customer.wishlist.toggle');
    Route::post('/catalogo/{product:slug}/resenas', [CatalogController::class, 'storeReview'])
        ->middleware('throttle:15,1')
        ->name('catalog.reviews.store');
});

// Portal del Cliente / Mis Pedidos y Compras
Route::middleware(['auth', EnsureClientProfileComplete::class])->group(function () {
    Route::get('/mis-pedidos', [CustomerPortalController::class, 'index'])->name('customer.orders');
    Route::post('/mis-pedidos/{inquiry}/comprobante', [CustomerPortalController::class, 'uploadReceipt'])
        ->middleware('throttle:10,1')
        ->name('customer.orders.receipt');
    Route::get('/mis-pedidos/compras/{sale}/comprobante.pdf', [CustomerPortalController::class, 'receipt'])->name('customer.sales.receipt');
});

// Completar CI y teléfono del cliente (después de Google o del registro)
Route::middleware('auth')->group(function () {
    Route::get('/completar-datos', [ClientProfileController::class, 'edit'])->name('client-profile.edit');
    Route::put('/completar-datos', [ClientProfileController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('client-profile.update');
});

// Dashboard del starter -> redirige según el rol
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn (Request $r) => redirect(AuthRedirect::for($r->user())))
        ->name('dashboard');
});

require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
