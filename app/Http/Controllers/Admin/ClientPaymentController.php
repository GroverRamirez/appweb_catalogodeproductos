<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashRegisterSession;
use App\Models\Client;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientPaymentController extends Controller
{
    /**
     * Registra un abono parcial o total a una venta a crédito de la cuenta corriente.
     */
    public function store(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'sale_id' => [
                'required',
                'integer',
                Rule::exists('ventas', 'id')->where(fn ($q) => $q->where('cliente_id', $client->id)),
            ],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', Rule::in(['efectivo', 'qr', 'transferencia'])],
            'receipt_number' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'sale_id.required' => 'Debes seleccionar una venta con saldo pendiente.',
            'sale_id.exists' => 'La venta no pertenece a este cliente o no es válida.',
            'amount.required' => 'Ingresa el monto del abono.',
            'amount.min' => 'El abono debe ser mayor a 0.',
            'payment_method.required' => 'Selecciona el método de cobro.',
        ]);

        $amount = (float) $data['amount'];

        $payment = DB::transaction(function () use ($request, $client, $data, $amount) {
            $sale = Sale::where('id', $data['sale_id'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($sale->estado !== 'confirmada', 422, 'Solo se pueden registrar abonos a ventas confirmadas.');
            abort_if((float) $sale->saldo_pendiente <= 0.001, 422, 'Esta venta ya se encuentra totalmente saldada.');

            $pending = (float) $sale->saldo_pendiente;
            if ($amount > $pending + 0.01) {
                abort(422, 'El monto del abono (Bs '.number_format($amount, 2, ',', '.').') no puede superar el saldo pendiente (Bs '.number_format($pending, 2, ',', '.').').');
            }

            // Si el pago es en efectivo, enlazar con la sesión de caja activa del cajero
            $cashSession = $data['payment_method'] === 'efectivo'
                ? CashRegisterSession::current($request->user()->id)
                : null;

            $payment = SalePayment::create([
                'numero_recibo_pago' => SalePayment::nextReceiptNumber(),
                'venta_id' => $sale->id,
                'cliente_id' => $client->id,
                'caja_sesion_id' => $cashSession?->id,
                'user_id' => $request->user()->id,
                'monto' => $amount,
                'metodo_pago' => $data['payment_method'],
                'comprobante_numero' => $data['receipt_number'] ?? null,
                'notas' => $data['notes'] ?? null,
            ]);

            $newPaid = (float) $sale->monto_pagado + $amount;
            $newPending = max(0, (float) $sale->total - $newPaid);

            $sale->update([
                'monto_pagado' => $newPaid,
                'saldo_pendiente' => $newPending,
                'estado_pago' => $newPending <= 0.001 ? 'pagado' : 'parcial',
            ]);

            return $payment;
        });

        $receiptNo = str_pad((string) $payment->numero_recibo_pago, 6, '0', STR_PAD_LEFT);

        return back()->with('success', [
            'message' => 'Abono registrado con éxito',
            'description' => "Recibo de abono #{$receiptNo} por Bs ".number_format($amount, 2, ',', '.'),
        ]);
    }
}
