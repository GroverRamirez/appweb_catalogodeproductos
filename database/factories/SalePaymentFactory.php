<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalePayment>
 */
class SalePaymentFactory extends Factory
{
    protected $model = SalePayment::class;

    public function definition(): array
    {
        return [
            'numero_recibo_pago' => fake()->unique()->numberBetween(1, 999999),
            'venta_id' => Sale::factory(),
            'cliente_id' => Client::factory(),
            'caja_sesion_id' => null,
            'user_id' => User::factory(),
            'monto' => fake()->randomFloat(2, 10, 500),
            'metodo_pago' => 'efectivo',
            'comprobante_numero' => null,
            'notas' => null,
        ];
    }
}
