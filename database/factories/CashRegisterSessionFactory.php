<?php

namespace Database\Factories;

use App\Models\CashRegisterSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashRegisterSession>
 */
class CashRegisterSessionFactory extends Factory
{
    protected $model = CashRegisterSession::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'monto_apertura' => 100.00,
            'abierto_en' => now(),
            'estado' => CashRegisterSession::STATUS_OPEN,
            'notas_apertura' => null,
        ];
    }

    /**
     * Indicate that the session is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => CashRegisterSession::STATUS_CLOSED,
            'cerrado_en' => now(),
            'cerrado_por' => $attributes['user_id'] ?? User::factory(),
            'monto_cierre_efectivo' => 100.00,
            'total_esperado_efectivo' => 100.00,
            'diferencia_efectivo' => 0.00,
            'diferencia_total' => 0.00,
        ]);
    }
}
