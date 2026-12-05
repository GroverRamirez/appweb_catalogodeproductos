<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashRegisterMovement;
use App\Models\CashRegisterSession;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CashRegisterController extends Controller
{
    public function index(Request $request): Response
    {
        $sessions = CashRegisterSession::query()
            ->with(['user:id,name', 'closer:id,name'])
            ->withCount(['sales', 'movements'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $currentSession = CashRegisterSession::current(auth()->id());

        return Inertia::render('admin/cash_registers/Index', [
            'sessions' => $sessions,
            'currentSession' => $currentSession ? [
                'id' => $currentSession->id,
                'opening_amount' => (float) $currentSession->monto_apertura,
                'opened_at' => $currentSession->abierto_en?->format('d/m/Y H:i'),
                'user_name' => $currentSession->user?->name,
                'summary' => $currentSession->calculateLiveSummary(),
            ] : null,
        ]);
    }

    public function current(): JsonResponse
    {
        $session = CashRegisterSession::current(auth()->id());

        if (! $session) {
            return response()->json(['session' => null]);
        }

        return response()->json([
            'session' => [
                'id' => $session->id,
                'opening_amount' => (float) $session->monto_apertura,
                'opened_at' => $session->abierto_en?->format('d/m/Y H:i'),
                'user_name' => $session->user?->name,
                'summary' => $session->calculateLiveSummary(),
            ],
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        $existing = CashRegisterSession::current($request->user()->id);
        if ($existing) {
            return back()->with('error', 'Ya existe una caja abierta en este momento.');
        }

        $data = $request->validate([
            'opening_amount' => ['required', 'numeric', 'min:0'],
            'opening_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'opening_amount.required' => 'El monto inicial de apertura es obligatorio.',
            'opening_amount.numeric' => 'El monto debe ser un número válido.',
            'opening_amount.min' => 'El monto de apertura no puede ser negativo.',
        ]);

        $session = CashRegisterSession::create([
            'user_id' => $request->user()->id,
            'monto_apertura' => $data['opening_amount'],
            'abierto_en' => now(),
            'estado' => CashRegisterSession::STATUS_OPEN,
            'notas_apertura' => $data['opening_notes'] ?? null,
        ]);

        return back()->with('success', [
            'message' => 'Caja abierta exitosamente',
            'description' => 'Fondo inicial: Bs '.number_format((float) $session->monto_apertura, 2, ',', '.'),
        ]);
    }

    public function storeMovement(Request $request): RedirectResponse
    {
        $session = CashRegisterSession::current($request->user()->id);
        if (! $session) {
            return back()->with('error', 'No hay ninguna caja abierta para registrar movimientos.');
        }

        $data = $request->validate([
            'type' => ['required', Rule::in([CashRegisterMovement::TYPE_INCOME, CashRegisterMovement::TYPE_EXPENSE])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::in(Sale::PAYMENT_METHODS)],
            'concept' => ['required', 'string', 'max:255'],
            'receipt_number' => ['nullable', 'string', 'max:50'],
        ], [
            'amount.required' => 'Debes ingresar el monto.',
            'amount.min' => 'El monto debe ser mayor a 0.',
            'concept.required' => 'Debes detallar el motivo o concepto del movimiento.',
        ]);

        CashRegisterMovement::create([
            'caja_sesion_id' => $session->id,
            'user_id' => $request->user()->id,
            'tipo' => $data['type'],
            'monto' => $data['amount'],
            'metodo_pago' => $data['payment_method'],
            'concepto' => $data['concept'],
            'comprobante_numero' => $data['receipt_number'] ?? null,
        ]);

        $typeName = $data['type'] === 'ingreso' ? 'Ingreso' : 'Egreso';

        return back()->with('success', "{$typeName} de caja menor registrado correctamente.");
    }

    public function close(Request $request, CashRegisterSession $session): RedirectResponse
    {
        abort_unless($session->estado === CashRegisterSession::STATUS_OPEN, 422, 'Esta caja ya está cerrada.');

        $data = $request->validate([
            'closing_cash_amount' => ['required', 'numeric', 'min:0'],
            'closing_qr_amount' => ['nullable', 'numeric', 'min:0'],
            'closing_transfer_amount' => ['nullable', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'closing_cash_amount.required' => 'Debes ingresar el conteo real de efectivo en caja.',
            'closing_cash_amount.min' => 'El monto en efectivo no puede ser negativo.',
        ]);

        $summary = $session->calculateLiveSummary();

        $realCash = (float) $data['closing_cash_amount'];
        $realQr = isset($data['closing_qr_amount']) ? (float) $data['closing_qr_amount'] : (float) $summary['expected_qr'];
        $realTransfer = isset($data['closing_transfer_amount']) ? (float) $data['closing_transfer_amount'] : (float) $summary['expected_transfer'];

        $expectedCash = (float) $summary['expected_cash'];
        $expectedQr = (float) $summary['expected_qr'];
        $expectedTransfer = (float) $summary['expected_transfer'];

        $cashDiff = $realCash - $expectedCash;
        $totalDiff = ($realCash + $realQr + $realTransfer) - ($expectedCash + $expectedQr + $expectedTransfer);

        $session->update([
            'estado' => CashRegisterSession::STATUS_CLOSED,
            'cerrado_en' => now(),
            'cerrado_por' => $request->user()->id,
            'monto_cierre_efectivo' => $realCash,
            'monto_cierre_qr' => $realQr,
            'monto_cierre_transferencia' => $realTransfer,
            'total_esperado_efectivo' => $expectedCash,
            'total_esperado_qr' => $expectedQr,
            'total_esperado_transferencia' => $expectedTransfer,
            'diferencia_efectivo' => $cashDiff,
            'diferencia_total' => $totalDiff,
            'notas_cierre' => $data['closing_notes'] ?? null,
        ]);

        return to_route('admin.cash-registers.show', $session)->with('success', [
            'message' => 'Caja cerrada y arqueo completado',
            'description' => 'Diferencia en efectivo: Bs '.number_format($cashDiff, 2, ',', '.'),
        ]);
    }

    public function show(CashRegisterSession $session): Response
    {
        $session->load([
            'user:id,name',
            'closer:id,name',
            'sales:id,caja_sesion_id,numero_recibo,cliente_nombre,metodo_pago,total,estado,created_at',
            'movements:id,caja_sesion_id,user_id,tipo,monto,metodo_pago,concepto,comprobante_numero,created_at',
            'movements.user:id,name',
        ]);

        return Inertia::render('admin/cash_registers/Show', [
            'session' => [
                'id' => $session->id,
                'status' => $session->estado,
                'opening_amount' => (float) $session->monto_apertura,
                'opened_at' => $session->abierto_en?->format('d/m/Y H:i'),
                'closed_at' => $session->cerrado_en?->format('d/m/Y H:i'),
                'user_name' => $session->user?->name,
                'closer_name' => $session->closer?->name,
                'closing_cash_amount' => (float) $session->monto_cierre_efectivo,
                'closing_qr_amount' => (float) $session->monto_cierre_qr,
                'closing_transfer_amount' => (float) $session->monto_cierre_transferencia,
                'expected_cash_total' => (float) $session->total_esperado_efectivo,
                'expected_qr_total' => (float) $session->total_esperado_qr,
                'expected_transfer_total' => (float) $session->total_esperado_transferencia,
                'cash_difference' => (float) $session->diferencia_efectivo,
                'total_difference' => (float) $session->diferencia_total,
                'opening_notes' => $session->notas_apertura,
                'closing_notes' => $session->notas_cierre,
                'summary' => $session->calculateLiveSummary(),
                'sales' => $session->sales,
                'movements' => $session->movements,
            ],
        ]);
    }
}
