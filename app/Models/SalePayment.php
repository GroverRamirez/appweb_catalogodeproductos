<?php

namespace App\Models;

use App\Models\Concerns\HasSpanishAliases;
use Database\Factories\SalePaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalePayment extends Model
{
    /** @use HasFactory<SalePaymentFactory> */
    use HasFactory, HasSpanishAliases;

    protected $table = 'venta_pagos';

    protected $fillable = [
        'payment_receipt_number',
        'numero_recibo_pago',
        'sale_id',
        'venta_id',
        'client_id',
        'cliente_id',
        'cash_register_session_id',
        'caja_sesion_id',
        'user_id',
        'amount',
        'monto',
        'payment_method',
        'metodo_pago',
        'receipt_number',
        'comprobante_numero',
        'notes',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'numero_recibo_pago' => 'integer',
            'monto' => 'decimal:2',
        ];
    }

    protected function aliases(): array
    {
        return [
            'payment_receipt_number' => 'numero_recibo_pago',
            'sale_id' => 'venta_id',
            'client_id' => 'cliente_id',
            'cash_register_session_id' => 'caja_sesion_id',
            'amount' => 'monto',
            'payment_method' => 'metodo_pago',
            'receipt_number' => 'comprobante_numero',
            'notes' => 'notas',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'venta_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'cliente_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class, 'caja_sesion_id');
    }

    /**
     * Correlativo único de recibos de pago / abono a cuenta corriente.
     */
    public static function nextReceiptNumber(): int
    {
        return (int) static::query()->lockForUpdate()->max('numero_recibo_pago') + 1;
    }
}
