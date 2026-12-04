<?php

namespace App\Models;

use App\Models\Concerns\HasSpanishAliases;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashRegisterMovement extends Model
{
    use HasFactory;
    use HasSpanishAliases;

    protected $table = 'caja_movimientos';

    public const TYPE_INCOME = 'ingreso';

    public const TYPE_EXPENSE = 'egreso';

    protected $fillable = [
        'caja_sesion_id',
        'cash_register_session_id',
        'user_id',
        'tipo',
        'type',
        'monto',
        'amount',
        'metodo_pago',
        'payment_method',
        'concepto',
        'concept',
        'comprobante_numero',
        'receipt_number',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
        ];
    }

    protected function aliases(): array
    {
        return [
            'cash_register_session_id' => 'caja_sesion_id',
            'type' => 'tipo',
            'amount' => 'monto',
            'payment_method' => 'metodo_pago',
            'concept' => 'concepto',
            'receipt_number' => 'comprobante_numero',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class, 'caja_sesion_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
