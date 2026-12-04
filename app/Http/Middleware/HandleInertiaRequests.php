<?php

namespace App\Http\Middleware;

use App\Models\Inquiry;
use App\Models\Setting;
use App\Services\ExchangeRate;
use App\Support\Toast;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Antes de responder, los avisos que los controladores dejaron en la sesión
     * con ->with('success'|'error'|'warning'|'info', ...) pasan al canal flash de
     * Inertia, que el front muestra como notificación (resources/js/lib/flashToast.ts).
     */
    public function handle(Request $request, Closure $next): Response
    {
        Toast::fromSession($request);

        return parent::handle($request, $next);
    }

    protected function assetUrl(mixed $path): ?string
    {
        if (! $path) {
            return null;
        }
        $str = (string) $path;

        return str_starts_with($str, 'http') ? $str : Storage::url($str);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'roles' => fn () => $user?->getRoleNames() ?? [],
                'permissions' => fn () => $user?->getAllPermissions()->pluck('name') ?? [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // Aviso al staff: consultas sin atender, para el badge del sidebar.
            'pendingInquiries' => fn () => $user?->can('inquiries.view')
                ? Inquiry::pending()->count()
                : null,
            'locale' => App::getLocale(),
            'translations' => fn () => trans('catalog'),
            'store' => fn () => [
                'name' => Setting::get('store_name', config('app.name', 'PC Store Pro')),
                'tagline' => Setting::get('store_tagline', ''),
                'whatsapp' => Setting::get('whatsapp_number', ''),
                'whatsapp_template' => Setting::get(
                    'whatsapp_message_template',
                    'Hola, me interesa el producto: {producto} (código {codigo}).'
                ),
                'email' => Setting::get('email_contact', ''),
                'address' => Setting::get('address', ''),
                'hours' => Setting::get('business_hours', ''),
                'currency' => Setting::get('currency', 'BOB'),
                'currency_symbol' => Setting::get('currency_symbol', 'Bs'),
                // La lista de precios esta en dolares y la tienda cobra en
                // bolivianos: el front necesita la cotizacion para mostrar el
                // precio del dia sin pedirla en cada pagina.
                'exchange_rate' => app(ExchangeRate::class)->current(),
                'exchange_rate_source' => app(ExchangeRate::class)->source(),
                'exchange_rate_updated_at' => app(ExchangeRate::class)->updatedAt(),
                'show_prices' => (bool) Setting::get('show_prices', true),
                'show_stock' => (bool) Setting::get('show_stock', true),
                'logo_url' => $this->assetUrl(Setting::get('logo_path')),
                'favicon_url' => $this->assetUrl(Setting::get('favicon_path')),
                'payment' => [
                    'bank_qr_enabled' => (bool) Setting::get('bank_qr_enabled', true),
                    'bank_qr_image_url' => $this->assetUrl(Setting::get('bank_qr_image')),
                    'bank_name' => (string) Setting::get('bank_name', ''),
                    'bank_account_holder' => (string) Setting::get('bank_account_holder', ''),
                    'bank_account_number' => (string) Setting::get('bank_account_number', ''),
                    'bank_payment_instructions' => (string) Setting::get('bank_payment_instructions', ''),
                ],
                'shipping' => [
                    'shipping_cost_flat' => (float) Setting::get('shipping_cost_flat', 25.00),
                    'free_shipping_threshold' => (float) Setting::get('free_shipping_threshold', 300.00),
                ],
            ],
        ];
    }
}
