<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CheckoutRequest;
use App\Http\Requests\Catalog\StoreInquiryRequest;
use App\Http\Requests\Catalog\ValidateCouponRequest;
use App\Models\Client;
use App\Models\Coupon;
use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewInquiryNotification;
use App\Notifications\OrderConfirmationNotification;
use App\Services\ExchangeRate;
use App\Services\TelegramNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class InquiryController extends Controller
{
    /**
     * Recibe una consulta desde el detalle del producto (un solo item).
     */
    public function store(StoreInquiryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = $request->user();

        $rates = app(ExchangeRate::class);
        $rate = $rates->current();

        $inquiry = DB::transaction(function () use ($data, $user, $rates, $rate) {
            $client = $this->resolveClient($data, $user);

            $inquiry = Inquiry::create([
                'client_id' => $client?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? $user?->email,
                'message' => $data['message'] ?? null,
                'source' => $data['source'] ?? 'web',
                'status' => 'pendiente',
                // Cotizacion con la que se cotizo: lo que el cliente vio es lo
                // que el staff tiene que poder honrar al contactarlo.
                'exchange_rate' => $rate,
            ]);

            if (! empty($data['product_id'])) {
                $product = Product::find($data['product_id']);
                if ($product) {
                    $qty = $data['quantity'] ?? 1;
                    // Las lineas se guardan en bolivianos, la moneda en la que
                    // se cobra; el precio de lista en dolares queda en el
                    // producto.
                    $unit = $rates->toBs($product->sale_price ?: $product->price, $rate);
                    InquiryItem::create([
                        'inquiry_id' => $inquiry->id,
                        'product_id' => $product->id,
                        'product_name_snapshot' => $product->name,
                        'product_code_snapshot' => $product->code,
                        'quantity' => $qty,
                        'unit_price' => $unit,
                    ]);
                    $inquiry->update(['total_estimated' => $unit * $qty]);
                }
            }

            return $inquiry;
        });

        $this->notifyAdmin($inquiry);

        return back()->with('success', '¡Recibimos tu consulta! Te contactaremos pronto.');
    }

    /**
     * Recibe el carrito completo desde /carrito (checkout).
     */
    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = $request->user();

        $rates = app(ExchangeRate::class);
        $rate = $rates->current();

        $inquiry = DB::transaction(function () use ($data, $user, $rates, $rate) {
            $client = $this->resolveClient($data, $user);

            $inquiry = Inquiry::create([
                'client_id' => $client?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? $user?->email,
                'message' => $data['message'] ?? null,
                'source' => $data['source'] ?? 'web',
                'status' => 'pendiente',
                'exchange_rate' => $rate,
            ]);

            $total = 0;
            $productIds = collect($data['items'])->pluck('product_id')->unique();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            foreach ($data['items'] as $row) {
                $p = $products->get($row['product_id']);
                if (! $p) {
                    continue;
                }
                // Precio del dia en bolivianos, calculado en el servidor:
                // el carrito del navegador puede traer el de ayer.
                $unit = $rates->toBs($p->sale_price ?: $p->price, $rate);
                $qty = (int) $row['quantity'];
                $total += $unit * $qty;

                InquiryItem::create([
                    'inquiry_id' => $inquiry->id,
                    'product_id' => $p->id,
                    'product_name_snapshot' => $p->name,
                    'product_code_snapshot' => $p->code,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                ]);
            }

            // Aplicar cupón si corresponde
            $discount = 0.0;
            $couponCode = null;
            if (! empty($data['coupon_code'])) {
                $code = strtoupper(trim($data['coupon_code']));
                $coupon = Coupon::where('codigo', $code)->lockForUpdate()->first();
                if ($coupon && $coupon->isUsable($total)) {
                    $discount = $coupon->discountFor($total);
                    $couponCode = $coupon->code;
                    $coupon->increment('usos_realizados');
                }
            }

            // Calcular costo de envío si aplica
            $deliveryType = $data['delivery_type'] ?? 'pickup';
            $shippingCost = 0.0;
            if ($deliveryType === 'shipping') {
                $flatRate = (float) Setting::get('shipping_cost_flat', 25.00);
                $freeThreshold = (float) Setting::get('free_shipping_threshold', 300.00);
                $shippingCost = ($total >= $freeThreshold && $freeThreshold > 0) ? 0.0 : $flatRate;
            }

            $inquiry->update([
                'delivery_type' => $deliveryType,
                'shipping_cost' => $shippingCost,
                'shipping_city' => $data['shipping_city'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'shipping_reference' => $data['shipping_reference'] ?? null,
                'total_estimated' => max(0, $total - $discount + $shippingCost),
                'coupon_code' => $couponCode,
                'discount_amount' => $discount > 0 ? $discount : null,
                // El uso ya quedó tomado arriba; la bandera es lo que permite
                // devolverlo una sola vez si esta consulta se cierra sin vender
                // o se elimina.
                'coupon_consumed' => $couponCode !== null,
            ]);

            return $inquiry;
        });

        $this->notifyAdmin($inquiry);
        $this->notifyCustomer($inquiry, $user);

        return redirect(URL::signedRoute('cart.thanks', ['inquiry' => $inquiry->public_token]))
            ->with('success', '¡Recibimos tu pedido! Te contactaremos pronto.');
    }

    /**
     * Valida un código de cupón vs subtotal. Devuelve JSON para el frontend del carrito.
     */
    /**
     * Identifica al cliente detrás de una consulta del catálogo.
     *
     * Si viene logueado, su cuenta manda: se busca el cliente ya enlazado a ese
     * usuario. Si no lo hay, se cae al teléfono, de modo que la consulta queda
     * en la ficha de quien ya compró en la tienda (sin enlazarle la cuenta).
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveClient(array $data, ?User $user): ?Client
    {
        if ($user) {
            $existing = Client::where('user_id', $user->id)->first();

            if ($existing) {
                return $existing;
            }
        }

        // La consulta queda en la ficha de ese teléfono, pero la cuenta NO se
        // enlaza a una ficha existente solo porque coincide el número:
        // cualquiera podría escribir el teléfono de otro. El enlace se hace
        // en "Completa tus datos" (Client::completeForUser), que además
        // compara el CI.
        return Client::resolveByPhone($data['customer_phone'] ?? null, [
            'name' => $data['customer_name'],
            'email' => $data['customer_email'] ?? null,
            'user_id' => $user?->id,
        ]);
    }

    public function validateCoupon(ValidateCouponRequest $request): JsonResponse
    {
        $data = $request->validated();

        $coupon = Coupon::where('codigo', $data['code'])->first();

        if (! $coupon || ! $coupon->isUsable((float) $data['subtotal'])) {
            return response()->json([
                'valid' => false,
                'message' => 'Cupón inválido, vencido o subtotal insuficiente.',
            ]);
        }

        return response()->json([
            'valid' => true,
            'code' => $coupon->code,
            'description' => $coupon->description,
            'type' => $coupon->type,
            'value' => (float) $coupon->value,
            'discount' => $coupon->discountFor((float) $data['subtotal']),
        ]);
    }

    /**
     * Sube el comprobante de pago/transferencia para una consulta específica.
     */
    public function uploadReceipt(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'receipt.required' => 'Debes seleccionar un archivo.',
            'receipt.file' => 'El archivo subido no es válido.',
            'receipt.mimes' => 'El comprobante debe ser una imagen (JPG, PNG, WebP) o un archivo PDF.',
            'receipt.max' => 'El comprobante no debe superar los 5 MB.',
        ]);

        if ($inquiry->comprobante_pago) {
            Storage::disk('public')->delete($inquiry->comprobante_pago);
        }

        $file = $request->file('receipt');
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = 'recibo_'.$inquiry->id.'_'.Str::random(12).'.'.$extension;
        $path = $file->storeAs('comprobantes_pago', $filename, 'public');

        $inquiry->update([
            'payment_receipt_path' => $path,
            'payment_status' => 'comprobante_subido',
        ]);

        $inquiry->notes()->create([
            'user_id' => $request->user()?->id,
            'body' => 'El cliente subió el comprobante de pago.',
        ]);

        return back()->with('success', '¡Comprobante de pago subido correctamente! Validaremos tu transferencia a la brevedad.');
    }

    /**
     * Envía email al `email_contact` configurado en settings y notificación instantánea a Telegram.
     */
    protected function notifyAdmin(Inquiry $inquiry): void
    {
        try {
            $adminEmail = Setting::get('email_contact');
            if ($adminEmail && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                Notification::route('mail', $adminEmail)
                    ->notify(new NewInquiryNotification($inquiry));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            app(TelegramNotificationService::class)->notifyNewInquiry($inquiry);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Envía la confirmación del pedido al correo de la cuenta del cliente.
     *
     * Solo a cuentas con correo verificado: el checkout es público y el
     * correo del formulario lo escribe cualquiera, así que mandar ahí
     * dejaría usar la tienda para enviar correos a direcciones ajenas.
     */
    protected function notifyCustomer(Inquiry $inquiry, ?User $user): void
    {
        try {
            if ($user && $user->email_verified_at && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                Notification::route('mail', $user->email)
                    ->notify(new OrderConfirmationNotification($inquiry));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
