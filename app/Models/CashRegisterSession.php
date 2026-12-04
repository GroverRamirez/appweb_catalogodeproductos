<?php

namespace App\Models;

use App\Models\Concerns\HasSpanishAliases;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegisterSession extends Model
{
    use HasFactory;
    use HasSpanishAliases;

    protected $table = 'caja_sesiones';

    public const STATUS_OPEN = 'abierta';

    public const STATUS_CLOSED = 'cerrada';

    protected $fillable = [
        'user_id',
        'monto_apertura',
        'opening_amount',
        'abierto_en',
        'opened_at',
        'cerrado_en',
        'closed_at',
        'cerrado_por',
        'closed_by',
        'estado',
        'status',
        'monto_cierre_efectivo',
        'closing_cash_amount',
        'monto_cierre_qr',
        'closing_qr_amount',
        'monto_cierre_transferencia',
        'closing_transfer_amount',
        'total_esperado_efectivo',
        'expected_cash_total',
        'total_esperado_qr',
        'expected_qr_total',
        'total_esperado_transferencia',
        'expected_transfer_total',
        'diferencia_efectivo',
        'cash_difference',
        'diferencia_total',
        'total_difference',
        'notas_apertura',
        'opening_notes',
        'notas_cierre',
        'closing_notes',
    ];

    protected function casts(): array
    {
        return [
            'monto_apertura' => 'decimal:2',
            'monto_cierre_efectivo' => 'decimal:2',
            'monto_cierre_qr' => 'decimal:2',
            'monto_cierre_transferencia' => 'decimal:2',
            'total_esperado_efectivo' => 'decimal:2',
            'total_esperado_qr' => 'decimal:2',
            'total_esperado_transferencia' => 'decimal:2',
            'diferencia_efectivo' => 'decimal:2',
            'diferencia_total' => 'decimal:2',
            'abierto_en' => 'datetime',
            'cerrado_en' => 'datetime',
        ];
    }

    protected function aliases(): array
    {
        return [
            'opening_amount' => 'monto_apertura',
            'opened_at' => 'abierto_en',
            'closed_at' => 'cerrado_en',
            'closed_by' => 'cerrado_por',
            'status' => 'estado',
            'closing_cash_amount' => 'monto_cierre_efectivo',
            'closing_qr_amount' => 'monto_cierre_qr',
            'closing_transfer_amount' => 'monto_cierre_transferencia',
            'expected_cash_total' => 'total_esperado_efectivo',
            'expected_qr_total' => 'total_esperado_qr',
            'expected_transfer_total' => 'total_esperado_transferencia',
            'cash_difference' => 'diferencia_efectivo',
            'total_difference' => 'diferencia_total',
            'opening_notes' => 'notas_apertura',
            'closing_notes' => 'notas_cierre',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'caja_sesion_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashRegisterMovement::class, 'caja_sesion_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('estado', self::STATUS_OPEN);
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('estado', self::STATUS_CLOSED);
    }

    /**
     * Retorna la sesión de caja abierta actualmente (por usuario o la activa general).
     */
    public static function current(?int $userId = null): ?self
    {
        return static::query()
            ->open()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->latest('id')
            ->first() ?? static::query()->open()->latest('id')->first();
    }

    /**
     * Calcula en tiempo real el arqueo y balance financiero de la sesión.
     */
    public function calculateLiveSummary(): array
    {
        $confirmedSales = $this->sales()
            ->where('estado', 'confirmada')
            ->get();

        $salesCash = (float) $confirmedSales->where('metodo_pago', 'efectivo')->sum('total');
        $salesQr = (float) $confirmedSales->where('metodo_pago', 'qr')->sum('total');
        $salesTransfer = (float) $confirmedSales->where('metodo_pago', 'transferencia')->sum('total');
        $salesTotal = $salesCash + $salesQr + $salesTransfer;

        $movements = $this->movements()->get();

        $incomesCash = (float) $movements->where('tipo', 'ingreso')->where('metodo_pago', 'efectivo')->sum('monto');
        $expensesCash = (float) $movements->where('tipo', 'egreso')->where('metodo_pago', 'efectivo')->sum('monto');

        $incomesQr = (float) $movements->where('tipo', 'ingreso')->where('metodo_pago', 'qr')->sum('monto');
        $expensesQr = (float) $movements->where('tipo', 'egreso')->where('metodo_pago', 'qr')->sum('monto');

        $incomesTransfer = (float) $movements->where('tipo', 'ingreso')->where('metodo_pago', 'transferencia')->sum('monto');
        $expensesTransfer = (float) $movements->where('tipo', 'egreso')->where('metodo_pago', 'transferencia')->sum('monto');

        $opening = (float) $this->monto_apertura;

        $expectedCash = $opening + $salesCash + $incomesCash - $expensesCash;
        $expectedQr = $salesQr + $incomesQr - $expensesQr;
        $expectedTransfer = $salesTransfer + $incomesTransfer - $expensesTransfer;
        $expectedTotal = $expectedCash + $expectedQr + $expectedTransfer;

        return [
            'opening_amount' => $opening,
            'sales_cash' => $salesCash,
            'sales_qr' => $salesQr,
            'sales_transfer' => $salesTransfer,
            'sales_total' => $salesTotal,
            'sales_count' => $confirmedSales->count(),
            'incomes_cash' => $incomesCash,
            'expenses_cash' => $expensesCash,
            'incomes_qr' => $incomesQr,
            'expenses_qr' => $expensesQr,
            'incomes_transfer' => $incomesTransfer,
            'expenses_transfer' => $expensesTransfer,
            'expected_cash' => $expectedCash,
            'expected_qr' => $expectedQr,
            'expected_transfer' => $expectedTransfer,
            'expected_total' => $expectedTotal,
        ];
    }
}
