<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\Sale;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Facades\Storage;

class QuotationPdf
{
    /**
     * Genera la proforma / cotización formal a partir de una consulta o pedido web.
     */
    public static function fromInquiry(Inquiry $inquiry, int $validityDays = 15): DomPdfInstance
    {
        $inquiry->loadMissing(['items.product', 'client']);

        $emittedAt = $inquiry->created_at ?? now();
        $validUntil = $emittedAt->copy()->addDays($validityDays);

        $items = $inquiry->items->map(function ($item) {
            return [
                'code' => $item->product_code_snapshot ?? $item->product?->code ?? '—',
                'name' => $item->product_name_snapshot ?? $item->product?->name ?? 'Producto',
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) ($item->quantity * $item->unit_price),
                'warranty_months' => $item->product?->meses_garantia ?? 0,
            ];
        });

        $subtotal = $items->sum('subtotal');
        $discount = (float) ($inquiry->discount_amount ?? 0);
        $shipping = (float) ($inquiry->shipping_cost ?? 0);
        $total = (float) ($inquiry->total_estimated ?? max(0, $subtotal - $discount + $shipping));

        $data = [
            'quotation_number' => 'COT-'.str_pad((string) $inquiry->id, 6, '0', STR_PAD_LEFT),
            'title' => 'COTIZACIÓN / PROFORMA COMERCIAL',
            'emitted_at' => $emittedAt->format('d/m/Y'),
            'valid_until' => $validUntil->format('d/m/Y'),
            'validity_days' => $validityDays,
            'customer' => [
                'name' => $inquiry->customer_name ?? 'Cliente Particular',
                'phone' => $inquiry->customer_phone ?? '—',
                'email' => $inquiry->customer_email ?? '—',
                'id_card' => $inquiry->client?->id_card ?? '—',
                'address' => $inquiry->shipping_address ?? $inquiry->client?->address ?? '—',
                'city' => $inquiry->shipping_city ?? 'Bolivia',
            ],
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => $total,
            'notes' => $inquiry->message,
            'tienda' => static::storeInfo(),
            'logo' => static::logoDataUri(),
            'moneda' => static::currencyFormatter(),
        ];

        return Pdf::loadView('pdf.quotation', $data)->setPaper('letter');
    }

    /**
     * Genera la proforma formal a partir de una venta o borrador de mostrador.
     */
    public static function fromSale(Sale $sale, int $validityDays = 15): DomPdfInstance
    {
        $sale->loadMissing(['items.product', 'client']);

        $emittedAt = $sale->created_at ?? now();
        $validUntil = $emittedAt->copy()->addDays($validityDays);

        $items = $sale->items->map(function ($item) {
            return [
                'code' => $item->product_code_snapshot ?? $item->product?->code ?? '—',
                'name' => $item->product_name_snapshot ?? $item->product?->name ?? 'Producto',
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) ($item->quantity * $item->unit_price),
                'warranty_months' => $item->meses_garantia ?? $item->product?->meses_garantia ?? 0,
            ];
        });

        $subtotal = (float) $sale->subtotal;
        $discount = (float) $sale->discount_amount;
        $total = (float) $sale->total;

        $data = [
            'quotation_number' => 'PRF-'.str_pad((string) ($sale->numero_recibo ?? $sale->id), 6, '0', STR_PAD_LEFT),
            'title' => 'PROFORMA / COTIZACIÓN FORMAL',
            'emitted_at' => $emittedAt->format('d/m/Y'),
            'valid_until' => $validUntil->format('d/m/Y'),
            'validity_days' => $validityDays,
            'customer' => [
                'name' => $sale->customer_name ?? 'Consumidor final',
                'phone' => $sale->customer_phone ?? '—',
                'email' => $sale->client?->email ?? '—',
                'id_card' => $sale->client?->id_card ?? '—',
                'address' => $sale->client?->address ?? '—',
                'city' => 'Bolivia',
            ],
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => 0.0,
            'total' => $total,
            'notes' => $sale->notes,
            'tienda' => static::storeInfo(),
            'logo' => static::logoDataUri(),
            'moneda' => static::currencyFormatter(),
        ];

        return Pdf::loadView('pdf.quotation', $data)->setPaper('letter');
    }

    private static function storeInfo(): array
    {
        return [
            'nombre' => (string) Setting::get('store_name', config('app.name')),
            'direccion' => (string) Setting::get('address', 'La Paz / Santa Cruz, Bolivia'),
            'telefono' => (string) Setting::get('whatsapp_number', '+591 70000000'),
            'email' => (string) Setting::get('email_contact', 'ventas@tienda.com'),
            'moneda' => (string) Setting::get('currency_symbol', 'Bs'),
        ];
    }

    private static function currencyFormatter(): \Closure
    {
        $symbol = (string) Setting::get('currency_symbol', 'Bs');

        return fn (float|int|string $val) => $symbol.' '.number_format((float) $val, 2, ',', '.');
    }

    private static function logoDataUri(): ?string
    {
        $path = Setting::get('logo_path');

        if (! $path || str_starts_with((string) $path, 'http')) {
            return null;
        }

        try {
            if (! Storage::exists((string) $path)) {
                return null;
            }

            return 'data:'.Storage::mimeType((string) $path)
                .';base64,'.base64_encode(Storage::get((string) $path));
        } catch (\Throwable) {
            return null;
        }
    }
}
