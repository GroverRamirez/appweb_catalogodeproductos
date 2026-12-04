<?php

namespace Database\Factories;

use App\Models\CashRegisterMovement;
use App\Models\CashRegisterSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashRegisterMovement>
 */
class CashRegisterMovementFactory extends Factory
{
    protected $model = CashRegisterMovement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'caja_sesion_id' => CashRegisterSession::factory(),
            'user_id' => User::factory(),
            'tipo' => CashRegisterMovement::TYPE_INCOME,
            'monto' => 50.00,
            'metodo_pago' => 'efectivo',
            'concepto' => 'Movimiento de prueba',
            'comprobante_numero' => null,
        ];
    }
}
