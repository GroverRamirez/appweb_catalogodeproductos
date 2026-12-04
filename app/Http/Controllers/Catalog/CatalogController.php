<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Jobs\RecordProductView;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductView;
use App\Models\Setting;
use App\Models\User;
use App\Services\ExchangeRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    /** Resolve an asset path to an absolute URL (same logic as HandleInertiaRequests). */
    private function assetUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : Storage::url($path);
    }

    /** Trim a string to at most $max chars, breaking at word boundary. */
    private function excerpt(?string $text, int $max = 155): ?string
    {
        if (! $text) {
            return null;
        }
        $text = strip_tags($text);

        return mb_strlen($text) <= $max ? $text : mb_substr($text, 0, $max - 1).'…';
    }

    public function home(): Response
    {
        $storeName = Setting::get('store_name', config('app.name'));
        $tagline = Setting::get('store_tagline', '');
        $logoUrl = $this->assetUrl(Setting::get('logo_path'));

        return Inertia::render('catalog/Home', [
            'banners' => Banner::query()
                ->active()
                ->orderBy('orden')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($b) => [
                    'id' => $b->id,
                    'title' => $b->title,
                    'subtitle' => $b->subtitle,
                    'image_url' => $b->image_url,
                    'link' => $b->link,
                    'cta_text' => $b->cta_text,
                ]),

            'featured' => ProductResource::collection(
                Product::query()
                    ->active()
                    ->featured()
                    ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre'])
                    ->take(10)
                    ->get()
            ),

            'newest' => ProductResource::collection(
                Product::query()
                    ->active()
                    ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre'])
                    ->latest()
                    ->take(10)
                    ->get()
            ),

            'categories' => Category::cachedHomeRoots(),

            'seo' => [
                'title' => '',            // empty → title callback returns just appName
                'description' => $tagline ?: null,
                'canonical' => url('/'),
                'og_image' => $logoUrl,
            ],
        ]);
    }

    public function index(Request $request): Response
    {
        $perPage = (int) (Setting::get('products_per_page', 15)) ?: 15;
        $storeName = Setting::get('store_name', config('app.name'));

        // La categoría se resuelve una sola vez acá porque la usan dos cosas: el
        // filtro de la consulta y el SEO de la página (título, descripción y
        // canonical de la landing de categoría).
        $category = $request->filled('category')
            ? Category::where('slug', $request->string('category')->toString())->first()
            : null;

        $rates = app(ExchangeRate::class);

        $products = Product::query()
            ->active()
            ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre'])
            ->search($request->string('q')->toString() ?: null)
            ->when($category, function ($q) use ($category) {
                // incluir subcategorías
                $ids = Category::where('id', $category->id)
                    ->orWhere('categoria_padre_id', $category->id)
                    ->pluck('id');
                $q->whereIn('categoria_id', $ids);
            })
            ->when($request->filled('brand'), function ($q) use ($request) {
                $slug = $request->string('brand')->toString();
                $brand = Brand::where('slug', $slug)->first();
                if ($brand) {
                    $q->where('marca_id', $brand->id);
                }
            })
            // El visitante filtra en bolivianos y la tabla guarda dolares:
            // los extremos se convierten antes de consultar, no despues.
            ->when($request->filled('min_price'), fn ($q) => $q->where('precio', '>=', $rates->toUsd($request->float('min_price'))))
            ->when($request->filled('max_price'), fn ($q) => $q->where('precio', '<=', $rates->toUsd($request->float('max_price'))))
            ->when($request->boolean('in_stock'), fn ($q) => $q->inStock())
            ->when($request->string('sort')->toString() === 'price_asc', fn ($q) => $q->orderBy('precio'))
            ->when($request->string('sort')->toString() === 'price_desc', fn ($q) => $q->orderByDesc('precio'))
            ->when($request->string('sort')->toString() === 'newest', fn ($q) => $q->latest())
            ->when($request->string('sort')->toString() === 'most_viewed', fn ($q) => $q->orderByDesc('visitas'))
            ->when($request->string('sort')->toString() === 'discount', function ($q) {
                $q->whereNotNull('precio_oferta')
                    ->whereColumn('precio_oferta', '<', 'precio')
                    ->orderByRaw('(1 - (precio_oferta / precio)) DESC');
            })
            ->when(! $request->filled('sort'), fn ($q) => $q->orderByDesc('destacado')->latest())
            ->paginate($perPage)
            ->withQueryString();

        $activeFilters = array_values(array_filter(
            ['q', 'category', 'brand', 'min_price', 'max_price', 'in_stock', 'sort'],
            fn (string $key) => $request->filled($key),
        ));

        // Una categoría sola es una página de aterrizaje real —tiene contenido
        // propio y el sitemap la publica—, así que se indexa con su título y su
        // canonical. El resto de los filtros (búsqueda, marca, precio, orden,
        // stock) multiplica URLs sobre el mismo contenido: esas siguen noindex.
        $isCategoryLanding = $category !== null && $activeFilters === ['category'];

        return Inertia::render('catalog/Index', [
            // through() transforma cada item con ProductResource pero conserva la
            // estructura plana del paginador (data, total, from, to, links[]) que
            // espera Index.vue y el componente Pagination.
            'products' => $products->through(fn (Product $p) => (new ProductResource($p))->resolve()),
            'filters' => $request->only(['q', 'category', 'brand', 'min_price', 'max_price', 'in_stock', 'sort']),
            'categories' => Category::cachedAll(),
            'brands' => Brand::cachedAll(),
            'seo' => [
                'title' => $isCategoryLanding ? $category->name : 'Catálogo',
                'description' => $this->excerpt($isCategoryLanding
                    ? "Comprá {$category->name} en {$storeName}: precios, stock disponible y asesoramiento para elegir."
                    : "Explora nuestro catálogo de productos de {$storeName}. Filtra por categoría, marca y precio."),
                'canonical' => $isCategoryLanding
                    ? url('/catalogo').'?category='.$category->slug
                    : url('/catalogo'),
                'og_image' => $this->assetUrl(Setting::get('logo_path')),
                'noindex' => $activeFilters !== [] && ! $isCategoryLanding,
            ],
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([
                'products' => [],
                'categories' => [],
                'total' => 0,
            ]);
        }

        $products = Product::query()
            ->active()
            ->search($q)
            ->with(['mainImage', 'category:id,nombre,slug', 'brand:id,nombre,slug'])
            ->limit(6)
            ->get();

        $categories = Category::query()
            ->active()
            ->where('nombre', 'like', "%{$q}%")
            ->limit(3)
            ->get(['id', 'nombre', 'slug']);

        $total = Product::query()->active()->search($q)->count();

        return response()->json([
            'products' => ProductResource::collection($products),
            'categories' => $categories->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->nombre,
                'slug' => $c->slug,
            ]),
            'total' => $total,
        ]);
    }

    /**
     * Devuelve productos complementarios para venta cruzada (cross-selling)
     * en el carrito desplegable y checkout.
     */
    public function cartSuggestions(Request $request): JsonResponse
    {
        $excludeRaw = (string) $request->input('exclude_ids', '');
        $excludeIds = array_filter(array_map('intval', explode(',', $excludeRaw)));

        $products = Product::query()
            ->active()
            ->where('stock', '>', 0)
            ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre'])
            ->orderByDesc('destacado')
            ->orderByDesc('visitas')
            ->limit(4)
            ->get();

        return response()->json([
            'products' => ProductResource::collection($products),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $product = Product::query()
            ->active()
            ->with(['images', 'attributes', 'category:id,nombre,slug', 'brand:id,nombre,slug'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Registrar vista de forma asíncrona (no bloquea el response).
        // La deduplicación se hace aquí de forma síncrona: escribimos la clave de
        // sesión ANTES del dispatch para que requests rápidos consecutivos no
        // encolen dos jobs para la misma visita.
        $sessionKey = "viewed_product_{$product->id}";
        if (! $request->session()->has($sessionKey)) {
            $request->session()->put($sessionKey, true);

            RecordProductView::dispatch(
                $product->id,
                (string) $request->ip(),
                $request->session()->getId(),
                substr((string) $request->userAgent(), 0, 500),
                substr((string) $request->header('referer'), 0, 500),
            );
        }

        // SEO — calcular antes de pasar el producto al Resource
        $mainImagePath = $product->images->firstWhere('principal', true)?->path
            ?? $product->images->first()?->path;
        $ogImage = $this->assetUrl($mainImagePath);

        $description = $this->excerpt($product->short_description ?? $product->description);

        $storeName = Setting::get('store_name', config('app.name'));
        $currency = Setting::get('currency', 'BOB');
        $showPrices = (bool) Setting::get('show_prices', true);
        $rates = app(ExchangeRate::class);

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $description,
            'sku' => $product->code,
            'url' => url('/catalogo/'.$product->slug),
            'image' => $ogImage ? [$ogImage] : [],
            'brand' => $product->brand
                ? ['@type' => 'Brand', 'name' => $product->brand->name]
                : null,
            'offers' => $showPrices ? [
                '@type' => 'Offer',
                'priceCurrency' => $currency,
                // El precio estructurado es el que el comprador paga hoy,
                // en la moneda en la que paga.
                'price' => number_format($rates->toBs($product->sale_price ?? $product->price), 2, '.', ''),
                'availability' => $product->stock > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'seller' => ['@type' => 'Organization', 'name' => $storeName],
            ] : null,
        ];

        return Inertia::render('catalog/Show', [
            'product' => new ProductResource($product),
            'related' => Inertia::defer(fn () => ProductResource::collection($this->buildRelated($product, 8))),
            'alsoViewed' => Inertia::defer(fn () => ProductResource::collection($this->buildAlsoViewed($product, 4))),
            'crossSelling' => Inertia::defer(fn () => ProductResource::collection($this->buildCrossSelling($product, 4))),
            'reviewsData' => Inertia::defer(fn () => $this->buildReviewsData($product, $request->user())),
            'seo' => [
                'title' => $product->name,
                'description' => $description,
                'canonical' => url('/catalogo/'.$product->slug),
                'og_image' => $ogImage,
                'og_type' => 'product',
                'json_ld' => $jsonLd,
            ],
        ]);
    }

    /**
     * Complementos sugeridos (venta cruzada) para la ficha del producto.
     */
    protected function buildCrossSelling(Product $product, int $count = 4): Collection
    {
        return Product::query()
            ->active()
            ->where('stock', '>', 0)
            ->where('id', '!=', $product->id)
            ->where('categoria_id', $product->categoria_id)
            ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre'])
            ->orderByDesc('visitas')
            ->limit($count)
            ->get();
    }

    /**
     * Datos y resumen de calificaciones/opiniones de clientes para el producto.
     */
    protected function buildReviewsData(Product $product, ?User $user): array
    {
        $reviews = $product->approvedReviews()
            ->with('user:id,name')
            ->latest()
            ->get();

        $avg = round((float) ($reviews->avg('calificacion') ?? 0), 1);
        $count = $reviews->count();

        $breakdown = [
            5 => $reviews->where('calificacion', 5)->count(),
            4 => $reviews->where('calificacion', 4)->count(),
            3 => $reviews->where('calificacion', 3)->count(),
            2 => $reviews->where('calificacion', 2)->count(),
            1 => $reviews->where('calificacion', 1)->count(),
        ];

        $userReview = $user ? $reviews->firstWhere('usuario_id', $user->id) : null;

        return [
            'average' => $avg,
            'count' => $count,
            'breakdown' => $breakdown,
            'user_review' => $userReview ? [
                'id' => $userReview->id,
                'rating' => $userReview->rating,
                'comment' => $userReview->comment,
                'created_at' => $userReview->created_at?->diffForHumans(),
            ] : null,
            'list' => $reviews->map(fn ($r) => [
                'id' => $r->id,
                'rating' => $r->rating,
                'comment' => $r->comment,
                'user_name' => $r->user?->name ?? 'Cliente verificado',
                'created_at' => $r->created_at?->diffForHumans(),
            ])->values()->all(),
        ];
    }

    /**
     * Guarda o actualiza la reseña de un cliente sobre un producto.
     */
    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Debes seleccionar una puntuación de 1 a 5 estrellas.',
            'rating.min' => 'La calificación mínima es 1 estrella.',
            'rating.max' => 'La calificación máxima es 5 estrellas.',
            'comment.max' => 'El comentario no puede superar los 1000 caracteres.',
        ]);

        ProductReview::updateOrCreate(
            [
                'producto_id' => $product->id,
                'usuario_id' => $request->user()->id,
            ],
            [
                'calificacion' => $data['rating'],
                'comentario' => ! empty($data['comment']) ? trim($data['comment']) : null,
                'es_aprobado' => true,
            ]
        );

        return back()->with('success', '¡Gracias por tu opinión! Tu calificación ha sido registrada.');
    }

    /**
     * Algoritmo de relacionados:
     *  1. Productos de la misma categoría Y misma marca (mejor match)
     *  2. Completar con productos de la misma categoría
     *  3. Si todavía falta, completar con la misma marca
     */
    protected function buildRelated(Product $product, int $count = 8): Collection
    {
        $base = Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre']);

        $collected = collect();

        if ($product->category_id && $product->brand_id) {
            $collected = $collected->concat(
                (clone $base)
                    ->where('categoria_id', $product->category_id)
                    ->where('marca_id', $product->brand_id)
                    ->inRandomOrder()
                    ->take($count)
                    ->get()
            );
        }

        if ($collected->count() < $count && $product->category_id) {
            $needed = $count - $collected->count();
            $collected = $collected->concat(
                (clone $base)
                    ->where('categoria_id', $product->category_id)
                    ->whereNotIn('id', $collected->pluck('id'))
                    ->inRandomOrder()
                    ->take($needed)
                    ->get()
            );
        }

        if ($collected->count() < $count && $product->brand_id) {
            $needed = $count - $collected->count();
            $collected = $collected->concat(
                (clone $base)
                    ->where('marca_id', $product->brand_id)
                    ->whereNotIn('id', $collected->pluck('id'))
                    ->inRandomOrder()
                    ->take($needed)
                    ->get()
            );
        }

        return $collected->take($count)->values();
    }

    /**
     * "También te puede interesar": productos más vistos en la misma categoría
     * (últimos 30 días), excluyendo el actual.
     */
    protected function buildAlsoViewed(Product $product, int $count = 4): Collection
    {
        if (! $product->category_id) {
            return collect();
        }

        $popularIds = ProductView::query()
            ->select('producto_id', DB::raw('COUNT(*) as views'))
            ->where('visto_en', '>=', now()->subDays(30))
            ->whereHas('product', fn ($q) => $q
                ->where('categoria_id', $product->category_id)
                ->where('id', '!=', $product->id)
            )
            ->groupBy('producto_id')
            ->orderByDesc('views')
            ->take($count)
            ->pluck('producto_id');

        if ($popularIds->isEmpty()) {
            // Fallback: por views_count total
            return Product::query()
                ->active()
                ->where('id', '!=', $product->id)
                ->where('categoria_id', $product->category_id)
                ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre'])
                ->orderByDesc('visitas')
                ->take($count)
                ->get();
        }

        return Product::query()
            ->active()
            ->whereIn('id', $popularIds)
            ->with(['mainImage', 'category:id,nombre', 'brand:id,nombre'])
            ->get()
            ->sortBy(fn ($p) => $popularIds->search($p->id))
            ->values();
    }
}
